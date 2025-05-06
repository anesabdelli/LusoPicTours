<?php
namespace App\Controller;

use App\Entity\Review;
use App\Entity\Service;
use App\Form\ReviewFormType;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReviewController extends AbstractController
{
    #[Route('/reviews/new/{bookingId}', name: 'app_review_new')]
    #[IsGranted('ROLE_USER')]
    public function new(
        int $bookingId,
        Request $request,
        BookingRepository $bookingRepository,
        EntityManagerInterface $em
    ): Response {
        $booking = $bookingRepository->find($bookingId);

        if (!$booking || $booking->getClient() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Unauthorized or invalid booking.');
        }

        if ($booking->getStatus() !== 'confirmed' || $booking->getReview()) {
            $this->addFlash('warning', 'You cannot review this booking.');
            return $this->redirectToRoute('app_booking_index'); // TODO : ameliorate redirection
        }

        $review = new Review();
        $review->setBooking($booking);
        $review->setUser($this->getUser()); // 👈 Assign the currently logged-in user

        $form = $this->createForm(ReviewFormType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($review);
            $em->flush();

            $this->addFlash('success', 'Review submitted successfully! It will be visible after moderation.');
            return $this->redirectToRoute('app_booking_index'); // TODO : ameliorate redirection
        }

        return $this->render('review/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Edit Review
    #[Route('/reviews/{id}/edit', name: 'app_review_edit')]
    #[IsGranted('ROLE_USER')]
    public function edit(Review $review, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('REVIEW_EDIT', $review);

        if ($review->isApproved()) {
            $this->addFlash('warning', 'Approved reviews cannot be edited.');
            return $this->redirectToRoute('app_booking_index');
        }

        $form = $this->createForm(ReviewFormType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $review->setIsEdited(true); // <- Mark as edited
            $em->flush();

            $this->addFlash('success', 'Review updated!');
            return $this->redirectToRoute('app_booking_index');
        }

        return $this->render('review/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }


    // Delete Review
    #[Route('/reviews/{id}', name: 'app_review_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function delete(Review $review, EntityManagerInterface $em, Request $request): Response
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

