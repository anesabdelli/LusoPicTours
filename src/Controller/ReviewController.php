<?php
namespace App\Controller;

use App\Entity\Review;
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
            return $this->redirectToRoute('client_dashboard');
        }

        $review = new Review();
        $review->setBooking($booking);

        $form = $this->createForm(ReviewFormType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($review);
            $em->flush();

            $this->addFlash('success', 'Review submitted successfully! It will be visible after moderation.');
            return $this->redirectToRoute('client_dashboard');
        }

        return $this->render('review/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

