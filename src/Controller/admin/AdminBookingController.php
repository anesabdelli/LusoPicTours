<?php

namespace App\Controller\admin;

use App\Entity\Booking;
use App\Form\admin\AdminBookingFormType;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/booking')]
// TODO : #[IsGranted('ROLE_ADMIN')]
final class AdminBookingController extends AbstractController{
    #[Route(name: 'app_admin_booking_index', methods: ['GET'])]
    public function index(BookingRepository $bookingRepository, PaginatorInterface $paginator, Request $request): Response
    {
        $query = $bookingRepository->createQueryBuilder('b')
            ->orderBy('b.id', 'ASC');

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1), // page actuelle, 1 par défaut
            10 // 10 résultats par page
        );

        return $this->render('admin/booking/index.html.twig', [
            'pagination' => $pagination,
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
    public function edit(Request $request, Booking $booking, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AdminBookingFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Booking updated successfully.');

            return $this->redirectToRoute('app_admin_booking_index');
        }

        return $this->render('admin/booking/edit.html.twig', [
            'booking' => $booking,
            'form' => $form->createView(),
        ]);
    }




}
