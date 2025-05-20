<?php

namespace App\Controller\admin;

use App\Entity\Booking;
use App\Entity\User;
use App\Form\admin\AdminBookingFormType;
use App\Form\admin\AdminBookingSearchFilterFormType;
use App\Model\BookingFilterData;
use App\Repository\BookingRepository;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/booking')]
final class AdminBookingController extends AbstractController
{
    #[Route(name: 'app_admin_booking_index', methods: ['GET'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        PaginatorInterface $paginator,
        Security $security
    ): Response {
        /** @var User $admin */
        $admin = $security->getUser(); // Get the logged-in admin

        $filterData = new BookingFilterData();
        $form = $this->createForm(AdminBookingSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        $qb = $bookingRepository->findByAdminFilters($filterData);

        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            12,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        return $this->render('admin/booking/index.html.twig', [
            'bookings'    => $pagination,
            'filterForm'  => $form->createView(),
            'admin'       => $admin, // pass admin to Twig if needed
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/{id}', name: 'app_admin_booking_show', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        return $this->render('admin/booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_booking_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        SendEmailService $sendEmailService
    ): Response {
        $originalStatus = $booking->getStatus();

        $form = $this->createForm(AdminBookingFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $newStatus = $booking->getStatus();
            if ($newStatus !== $originalStatus) {
                $this->sendBookingStatusEmail($sendEmailService, $booking);
            }

            $this->addFlash('success', 'Réservation mise à jour avec succès.');
            return $this->redirectToRoute('app_admin_booking_index');
        }

        return $this->render('admin/booking/edit.html.twig', [
            'booking' => $booking,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/change-status', name: 'app_admin_booking_change_status', methods: ['POST'])]
    public function changeStatus(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        SendEmailService $sendEmailService
    ): Response {
        if (!$this->isCsrfTokenValid('change_status' . $booking->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $newStatus = $request->request->get('status');

        if (in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed', 'refunded'], true)) {
            $booking->setStatus($newStatus);
            $entityManager->flush();

            $this->sendBookingStatusEmail($sendEmailService, $booking);
            $this->addFlash('success', 'Statut de la réservation mis à jour.');
        } else {
            $this->addFlash('error', 'Statut invalide.');
        }

        return $this->redirectToRoute('app_admin_booking_index');
    }

    #[Route('/{id}/validate', name: 'app_admin_booking_validate', methods: ['GET'])]
    public function validate(Booking $booking): Response
    {
        return $this->redirectToRoute('app_admin_booking_edit', ['id' => $booking->getId()]);
    }

    /**
     * Sends an email to the client using the appropriate template based on the booking status.
     */
    private function sendBookingStatusEmail(SendEmailService $sendEmailService, Booking $booking): void
    {
        $status = $booking->getStatus();
        $templatePath = sprintf('booking/%s', $status);

        $sendEmailService->send(
            'no-reply@lusopictours.com',
            $booking->getClient()->getEmail(),
            'Mise à jour de votre réservation',
            $templatePath,
            ['booking' => $booking]
        );
    }

}
