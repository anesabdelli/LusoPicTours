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
use Symfony\Component\Routing\Attribute\Route;

#[Route('/booking')]
final class BookingController extends AbstractController{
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

            // Notify all admins
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    'Nouvelle réservation reçue',
                    'booking/admin_new_booking_notification',
                    ['booking' => $booking]
                );
            }

            return $this->redirectToRoute('app_booking_index');
        }

        return $this->render('booking/new.html.twig', [
            'form'    => $form->createView(),
            'service' => $service,
        ]);
    }


    #[Route('/{id}', name: 'app_booking_show', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Vérification d’accès : seul le client ou l’admin peut voir
        if ($booking->getClient() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas voir cette réservation.');
        }

        return $this->render('booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_booking_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Booking $booking, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        // Seul le client peut modifier, et seulement si le statut est « en attente »
        if ($booking->getClient() !== $user || $booking->getStatus() !== 'en attente') {
            throw $this->createAccessDeniedException('Modification impossible.');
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

    #[Route('/{id}/delete', name: 'app_booking_delete', methods: ['POST'])]
    public function delete(Request $request, Booking $booking, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if ($booking->getClient() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Suppression impossible.');
        }

        if ($this->isCsrfTokenValid('delete' . $booking->getId(), $request->request->get('_token'))) {
            $entityManager->remove($booking);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_booking_index');
    }

}
