<?php
// src/Controller/ReviewController.php

namespace App\Controller;

use App\Entity\Review;
use App\Form\ReviewFormType;
use App\Repository\BookingRepository;
use App\Repository\UserRepository;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ReviewController extends AbstractController
{
    #[Route('/reviews/new/{bookingId}', name: 'app_review_new')]
    public function new(
        int $bookingId,
        Request $request,
        BookingRepository $bookingRepository,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        SendEmailService $sendEmailService
    ): Response {
        $booking = $bookingRepository->find($bookingId);

        if (
            !$booking
            || $booking->getClient() !== $this->getUser()
            || $booking->getStatus() !== 'confirmed'
            || $booking->getReview()
        ) {
            throw $this->createAccessDeniedException('Unauthorized or invalid booking.');
        }

        $review = (new Review())
            ->setBooking($booking)
            ->setUser($this->getUser());

        $form = $this->createForm(ReviewFormType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($review);
            $em->flush();

            // — Notify all admins —
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    'Nouvel avis à modérer',
                    'review_notification',
                    ['review'  => $review]
                );
            }

            $this->addFlash('success', 'Review submitted successfully! It will be visible after moderation.');
            return $this->redirectToRoute('app_booking_index');
        }

        return $this->render('review/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reviews/{id}/edit', name: 'app_review_edit')]
    public function edit(
        Review $review,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        SendEmailService $sendEmailService
    ): Response {
        if ($review->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You are not allowed to edit this review.');
        }

        $form = $this->createForm(ReviewFormType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $review->setIsEdited(true);
            $review->setIsApproved(false);
            $em->flush();

            // — Notify all admins of the edited review —
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    'Avis modifié en attente de modération',
                    'review_notification',
                    ['review' => $review]
                );
            }

            $this->addFlash('success', 'Review updated and sent for moderation.');

            $serviceId = $request->query->get('redirectService');
            if ($serviceId) {
                return $this->redirectToRoute('app_service_show', [
                    'id'          => $serviceId,
                    'showReviews' => 1
                ]);
            }

            return $this->redirectToRoute('app_booking_index');
        }

        return $this->render('review/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reviews/{id}', name: 'app_review_delete', methods: ['POST'])]
    public function delete(Request $request, Review $review, EntityManagerInterface $em): Response
    {
        if ($this->getUser() !== $review->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete'.$review->getId(), $request->request->get('_token'))) {
            $em->remove($review);
            $em->flush();
            $this->addFlash('success', 'Review deleted successfully.');
        }

        return $this->redirectToRoute('app_booking_index');
    }
}
