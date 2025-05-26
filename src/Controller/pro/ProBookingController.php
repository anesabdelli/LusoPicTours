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
use Symfony\Component\Routing\Attribute\Route;

#[Route('/pro/booking')]
final class ProBookingController extends AbstractController
{
    #[Route(name: 'app_pro_booking_index', methods: ['GET'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        PaginatorInterface $paginator,
        Security $security
    ): Response {
        /** @var User $pro */
        $pro = $security->getUser();

        $filterData = new BookingFilterData();
        $form = $this->createForm(ProBookingSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        $qb = $bookingRepository->findFilteredBookingsForPro($filterData, $pro);
        $pagination = $paginator->paginate($qb, $request->query->getInt('page', 1), 12, [
            'wrap-queries' => true,
            'useOutputWalkers' => true,
        ]);

        return $this->render('pro/booking/index.html.twig', [
            'bookings' => $pagination,
            'filterForm' => $form->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/{id}', name: 'app_pro_booking_details', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($booking->getService()->getProfessionalProfile()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('pro/booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_pro_booking_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        /** @var User $user */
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

            $this->addFlash('success', 'Réservation mise à jour avec succès.');
            return $this->redirectToRoute('app_pro_booking_index');
        }

        return $this->render('pro/booking/edit.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }

    #[Route('/{id}/change-status', name: 'app_pro_booking_change_status', methods: ['POST'])]
    public function changeStatus(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($booking->getService()->getProfessionalProfile()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        $newStatus = $request->request->get('status');

        if (in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed', 'refunded', 'paid'], true)) {
            $booking->setStatus($newStatus);
            $entityManager->flush();

            $bookingStatusUpdater->notifyStatusChange($booking);

            $this->addFlash('success', 'Statut de la réservation mis à jour.');
        } else {
            $this->addFlash('error', 'Statut invalide.');
        }

        return $this->redirectToRoute('app_pro_booking_index');
    }

}
