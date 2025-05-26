<?php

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
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller handling all review-related operations for users.
 *
 * This controller manages the creation, editing, and deletion of reviews
 * associated with bookings, ensuring proper authorization and notification
 * of administrators.
 */
#[IsGranted('ROLE_USER')]
class ReviewController extends AbstractController
{
    /**
     * Creates a new review for a specific booking.
     *
     * @param int                    $bookingId         The ID of the booking to review
     * @param Request                $request           The HTTP request object containing form data
     * @param BookingRepository      $bookingRepository Repository to fetch booking data
     * @param EntityManagerInterface $em                Doctrine entity manager to persist data
     * @param UserRepository         $userRepository    Repository to fetch user data
     * @param SendEmailService       $sendEmailService  Service to send email notifications
     *
     * @return Response The rendered response or redirect after form submission
     *
     * @throws AccessDeniedHttpException If the user is unauthorized or the booking is invalid
     */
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

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $em->persist($review);
                $em->flush();

                // Notify all admins of the new review
                $admins = $userRepository->findByRole('ROLE_ADMIN');
                foreach ($admins as $admin) {
                    $sendEmailService->send(
                        'no-reply@lusopictours.com',
                        $admin->getEmail(),
                        'New Review Awaiting Moderation',
                        'review_notification',
                        ['review' => $review]
                    );
                }

                $this->addFlash('success', 'Review submitted successfully! It will be visible after moderation.');
                return $this->redirectToRoute('app_booking_index');
            } else {
                $this->addFlash('error', 'Form validation failed. Please check your input.');
            }
        }

        return $this->render('review/new.html.twig', [
            'form' => $form,
            'booking' => $booking,
        ]);
    }

    /**
     * Edits an existing review submitted by the current user.
     *
     * @param Review                 $review            The review entity to edit
     * @param Request                $request           The HTTP request object containing form data
     * @param EntityManagerInterface $em                Doctrine entity manager to persist changes
     * @param UserRepository         $userRepository    Repository to fetch user data
     * @param SendEmailService       $sendEmailService  Service to send email notifications
     *
     * @return Response The rendered response or redirect after form submission
     *
     * @throws AccessDeniedHttpException If the user is not authorized to edit the review
     */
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

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $review->setIsEdited(true);
                $review->setIsApproved(false);
                $em->flush();

                // Notify all admins of the edited review
                $admins = $userRepository->findByRole('ROLE_ADMIN');
                foreach ($admins as $admin) {
                    $sendEmailService->send(
                        'no-reply@lusopictours.com',
                        $admin->getEmail(),
                        'Edited Review Awaiting Moderation',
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
            } else {
                $this->addFlash('error', 'Form validation failed. Please check your input.');
            }
        }

        return $this->render('review/edit.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Deletes a review submitted by the current user.
     *
     * @param Request                $request The HTTP request object containing CSRF token
     * @param Review                 $review  The review entity to delete
     * @param EntityManagerInterface $em      Doctrine entity manager to remove the entity
     *
     * @return Response Redirect to the booking index page after deletion
     *
     * @throws AccessDeniedHttpException If the user is not authorized to delete the review
     */
    #[Route('/reviews/{id}', name: 'app_review_delete', methods: ['POST'])]
    public function delete(Request $request, Review $review, EntityManagerInterface $em): Response
    {
        if ($this->getUser() !== $review->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $review->getId(), $request->request->get('_token'))) {
            $em->remove($review);
            $em->flush();
            $this->addFlash('success', 'Review deleted successfully.');
        }

        return $this->redirectToRoute('app_booking_index');
    }
}