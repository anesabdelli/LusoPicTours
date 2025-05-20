<?php

namespace App\Controller\pro;

use App\Entity\Booking;
use App\Entity\User;
use App\Form\pro\ProBookingFormType;
use App\Form\pro\ProBookingSearchFilterFormType;
use App\Model\BookingFilterData;
use App\Repository\BookingRepository;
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
            'bookings'   => $pagination,
            'filterForm' => $form->createView(),
            'showFilters'=> $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/{id}', name: 'app_pro_booking_details', methods: ['GET'])]
    public function viewBookingDetails(Booking $booking): Response
    {
        if ($this->getUser() !== $booking->getService()->getProfessionalProfile()->getUserProfile()) {
            throw $this->createAccessDeniedException('You do not have access to this booking.');
        }

        return $this->render('pro/booking/details.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/confirm/{id}', name: 'app_pro_booking_confirm', methods: ['GET', 'POST'])]
    public function confirmBooking(int $id, BookingRepository $bookingRepository, EntityManagerInterface $entityManager, Request $request): Response
    {
        $booking = $bookingRepository->find($id);
        if (!$booking) {
            throw $this->createNotFoundException('Booking not found.');
        }

        $form = $this->createForm(ProBookingFormType::class, $booking, [
            'service' => $booking->getService(),
            'client' => $booking->getClient(),
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $booking->setStatus('confirmed');
            $entityManager->flush();

            $this->addFlash('success', 'Booking confirmed successfully.');
            return $this->redirectToRoute('app_pro_booking_index');
        }

        return $this->render('pro/booking/payment_confirmed.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }

    #[Route('/cancel/{id}', name: 'app_pro_booking_cancel', methods: ['GET', 'POST'])]
    public function cancelBooking(int $id, BookingRepository $bookingRepository, EntityManagerInterface $entityManager, Request $request): Response
    {
        $booking = $bookingRepository->find($id);
        if (!$booking) {
            throw $this->createNotFoundException('Booking not found.');
        }

        $form = $this->createForm(ProBookingFormType::class, $booking, [
            'service' => $booking->getService(),
            'client' => $booking->getClient(),
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $booking->setStatus('cancelled');
            $entityManager->flush();

            $this->addFlash('success', 'Booking cancelled successfully.');
            return $this->redirectToRoute('app_pro_booking_index');
        }

        return $this->render('pro/booking/cancel.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }

    #[Route('/edit/{id}', name: 'app_pro_booking_edit', methods: ['GET', 'POST'])]
    public function editBooking(int $id, Request $request, BookingRepository $bookingRepository, EntityManagerInterface $entityManager): Response
    {
        $booking = $bookingRepository->find($id);
        if (!$booking) {
            throw $this->createNotFoundException('Booking not found.');
        }

        if ($this->getUser() !== $booking->getService()->getProfessionalProfile()->getUserProfile()) {
            throw $this->createAccessDeniedException('You do not have access to edit this booking.');
        }

        $form = $this->createForm(ProBookingFormType::class, $booking, [
            'service' => $booking->getService(),
            'client' => $booking->getClient(),
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Booking updated successfully.');
            return $this->redirectToRoute('app_pro_booking_details', ['id' => $booking->getId()]);
        }

        return $this->render('pro/booking/edit.html.twig', [
            'form' => $form->createView(),
            'booking' => $booking,
        ]);
    }
}
