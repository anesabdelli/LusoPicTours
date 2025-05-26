<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\User;
use App\Form\BookingFormType;
use App\Form\BookingSearchFilterFormType;
use App\Model\BookingFilterData;
use App\Repository\BookingRepository;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_USER')]
final class BookingController extends AbstractController
{
    /**
     * Displays a paginated list of bookings for the logged-in user with filtering options.
     *
     * @param Request $request The HTTP request object containing query parameters.
     * @param BookingRepository $bookingRepository Repository to fetch booking data.
     * @param PaginatorInterface $paginator Service to handle pagination of results.
     * @return Response The rendered response with the list of bookings.
     */
    #[Route(name: 'app_booking_index', methods: ['GET'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        PaginatorInterface $paginator
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('error', 'You must be logged in to view your bookings.');
            return $this->redirectToRoute('app_login');
        }

        $filterData = new BookingFilterData();
        $filterForm = $this->createForm(BookingSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        $qb = $bookingRepository->findFilteredBookingsForUser($filterData, $user);

        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            12,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
                'template' => 'Pagination/pagination.html.twig',
            ]
        );

        return $this->render('booking/index.html.twig', [
            'bookings'    => $pagination,
            'filterForm'  => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Creates a new booking for a specific service and notifies the service provider.
     *
     * @param Request $request The HTTP request object containing form data.
     * @param EntityManagerInterface $entityManager Doctrine entity manager to persist data.
     * @param ServiceRepository $serviceRepository Repository to fetch service data.
     * @param UserRepository $userRepository Repository to fetch user data.
     * @param SendEmailService $sendEmailService Service to send email notifications.
     * @param int $serviceId The ID of the service to book.
     * @return Response The rendered response or redirect after form submission.
     * @throws NotFoundHttpException If the service is not found.
     */
    #[Route('/new/{serviceId}', name: 'app_booking_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ServiceRepository $serviceRepository,
        UserRepository $userRepository,
        SendEmailService $sendEmailService,
        int $serviceId
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('error', 'You must be logged in to make a booking.');
            return $this->redirectToRoute('app_login');
        }

        $service = $serviceRepository->find($serviceId);
        if (!$service) {
            throw $this->createNotFoundException('Service not found');
        }

        $booking = new Booking();
        $booking->setClient($user);
        $booking->setService($service);

        $form = $this->createForm(BookingFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($booking);
            $entityManager->flush();

            // Notify the service provider
            $professionalProfile = $service->getProfessionalProfile();
            if ($professionalProfile) {
                $provider = $professionalProfile->getUserProfile();
                if ($provider) {
                    $sendEmailService->send(
                        'no-reply@lusopictours.com',
                        $provider->getEmail(),
                        'New Booking Received - Action Required',
                        'booking/pro_new_booking_notification',
                        ['booking' => $booking]
                    );
                }
            }

            return $this->redirectToRoute('app_booking_index');
        }

        return $this->render('booking/new.html.twig', [
            'form'    => $form->createView(),
            'service' => $service,
        ]);
    }

    /**
     * Displays the details of a specific booking.
     *
     * @param Booking $booking The booking entity to display.
     * @return Response The rendered response with booking details.
     * @throws AccessDeniedHttpException If the user is not authorized.
     */
    #[Route('/{id}', name: 'app_booking_show', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Access check: only the client or an admin can view the booking
        if ($booking->getClient() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You are not authorized to view this booking.');
        }

        return $this->render('booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    /**
     * Edits an existing booking.
     *
     * @param Request $request The HTTP request object containing form data.
     * @param Booking $booking The booking entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager to persist changes.
     * @return Response The rendered response or redirect after form submission.
     * @throws AccessDeniedHttpException If editing is not allowed.
     */
    #[Route('/{id}/edit', name: 'app_booking_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Booking $booking, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        // Only the client can edit, and only if the status is "pending"
        if ($booking->getClient() !== $user || $booking->getStatus() !== 'pending') {
            throw $this->createAccessDeniedException('Editing is not allowed.');
        }

        $form = $this->createForm(BookingFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('app_booking_show', ['id' => $booking->getId()]);
        }

        return $this->render('booking/edit.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }

    /**
     * Cancels a booking by updating its status to "cancelled" and notifies the service provider.
     *
     * @param Request $request The HTTP request object containing CSRF token.
     * @param Booking $booking The booking entity to cancel.
     * @param EntityManagerInterface $entityManager Doctrine entity manager to persist changes.
     * @param SendEmailService $sendEmailService Service to send email notifications.
     * @return Response Redirect to the booking index page after cancellation.
     * @throws AccessDeniedHttpException If cancellation is not allowed.
     */
    #[Route('/{id}/cancel', name: 'app_booking_cancel', methods: ['POST'])]
    public function cancel(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        SendEmailService $sendEmailService
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        // Only the client can cancel, and only if the status is "pending"
        if ($booking->getClient() !== $user || $booking->getStatus() !== 'pending') {
            throw $this->createAccessDeniedException('Cancellation is not allowed.');
        }

        if ($this->isCsrfTokenValid('cancel' . $booking->getId(), $request->request->get('_token'))) {
            $booking->setStatus('cancelled');
            $entityManager->flush();

            // Notify the service provider
            $professionalProfile = $booking->getService()->getProfessionalProfile();
            if ($professionalProfile) {
                $provider = $professionalProfile->getUserProfile();
                if ($provider) {
                    $sendEmailService->send(
                        'no-reply@lusopictours.com',
                        $provider->getEmail(),
                        'Booking Cancelled',
                        'booking/pro_cancelled_booking_notification',
                        ['booking' => $booking]
                    );
                }
            }

            $this->addFlash('success', 'The booking has been successfully cancelled.');
        }

        return $this->redirectToRoute('app_booking_index');
    }
}