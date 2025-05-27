<?php

namespace App\Controller\pro;

use App\Entity\Booking;
use App\Entity\User;
use App\Form\pro\ProBookingFormType;
use App\Form\pro\ProBookingSearchFilterFormType;
use App\Model\BookingFilterData;
use App\Repository\BookingRepository;
use App\Service\BookingStatusUpdaterService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for managing professional booking operations.
 *
 * This controller handles the CRUD operations and status updates for bookings
 * from the professional's perspective, ensuring that only authorized professionals
 * can access and modify their own bookings.
 *
 */
#[Route('/pro/booking')]
final class ProBookingController extends AbstractController
{
    /**
     * Displays a paginated list of bookings for the authenticated professional.
     *
     * This action allows the professional to view and filter their bookings. It supports
     * pagination and filtering through a form. The bookings are filtered based on the
     * professional's ID and the provided filter criteria.
     *
     * @param Request $request The HTTP request object.
     * @param BookingRepository $bookingRepository Repository for accessing booking data.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param Security $security Symfony security service for user authentication.
     *
     * @return Response The rendered view with the list of bookings and filter form.
     */
    #[Route(name: 'app_pro_booking_index', methods: ['GET'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        PaginatorInterface $paginator,
        Security $security
    ): Response {
        /** @var User $pro The authenticated professional user */
        $pro = $security->getUser();

        $filterData = new BookingFilterData();
        $form = $this->createForm(ProBookingSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        $qb = $bookingRepository->findFilteredBookingsForPro($filterData, $pro);
        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            12,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        return $this->render('pro/booking/index.html.twig', [
            'bookings' => $pagination,
            'filterForm' => $form->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Displays the details of a specific booking.
     *
     * This action renders the details of a booking, ensuring that only the professional
     * associated with the booking's service can view it.
     *
     * @param Booking $booking The booking entity to display.
     *
     * @return Response The rendered view with booking details.
     *
     * @throws AccessDeniedHttpException If the authenticated user is not the professional associated with the booking.
     */
    #[Route('/{id}', name: 'app_pro_booking_details', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        /** @var User $user The authenticated user */
        $user = $this->getUser();

        if ($booking->getService()->getProfessionalProfile()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('pro/booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    /**
     * Allows the professional to edit a booking.
     *
     * This action provides a form for editing a booking's details. It ensures that only the
     * professional associated with the booking can edit it. Upon successful submission, the booking
     * is updated, and a status change notification is sent if the status has changed.
     *
     * @param Request $request The HTTP request object.
     * @param Booking $booking The booking entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param BookingStatusUpdaterService $bookingStatusUpdater Service for handling booking status updates and notifications.
     *
     * @return Response The rendered edit form or a redirect response upon successful update.
     *
     * @throws AccessDeniedHttpException If the authenticated user is not the professional associated with the booking.
     */
    #[Route('/{id}/edit', name: 'app_pro_booking_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        /** @var User $user The authenticated user */
        $user = $this->getUser();

        if ($booking->getService()->getProfessionalProfile()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        $originalStatus = $booking->getStatus();

        $form = $this->createForm(ProBookingFormType::class, $booking, [
            'service' => $booking->getService(),
            'client' => $booking->getClient(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            if ($booking->getStatus() !== $originalStatus) {
                $bookingStatusUpdater->notifyStatusChange($booking);
            }

            $this->addFlash('success', 'Booking updated successfully.');
            return $this->redirectToRoute('app_pro_booking_index');
        }

        return $this->render('pro/booking/edit.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }

    /**
     * Updates the status of a booking.
     *
     * This action allows the professional to change the status of a booking via a POST request.
     * It validates the new status and updates the booking, triggering a status change notification.
     *
     * @param Request $request The HTTP request object containing the new status.
     * @param Booking $booking The booking entity to update.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param BookingStatusUpdaterService $bookingStatusUpdater Service for handling booking status updates and notifications.
     *
     * @return Response A redirect response to the booking index page.
     *
     * @throws AccessDeniedHttpException If the authenticated user is not the professional associated with the booking.
     */
    #[Route('/{id}/change-status', name: 'app_pro_booking_change_status', methods: ['POST'])]
    public function changeStatus(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        /** @var User $user The authenticated user */
        $user = $this->getUser();

        if ($booking->getService()->getProfessionalProfile()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        $newStatus = $request->request->get('status');

        if (in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed', 'refunded', 'paid'], true)) {
            $booking->setStatus($newStatus);
            $entityManager->flush();

            $bookingStatusUpdater->notifyStatusChange($booking);

            $this->addFlash('success', 'Booking status updated successfully.');
        } else {
            $this->addFlash('error', 'Invalid status provided.');
        }

        return $this->redirectToRoute('app_pro_booking_index');
    }
}