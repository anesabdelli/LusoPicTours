<?php

namespace App\Controller\admin;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing review-related actions for administrators.
 *
 * Handles listing, viewing, approving, rejecting, and deleting reviews, with inline status editing.
 * Access is restricted to users with the ROLE_ADMIN role.
 *
 */
#[Route('/admin/review')]
#[IsGranted('ROLE_ADMIN')]
final class AdminReviewController extends AbstractController
{
    /**
     * Displays a paginated list of reviews with inline status editing.
     *
     * @param Request $request The HTTP request object.
     * @param ReviewRepository $reviewRepository Repository for review entities.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of reviews.
     */
    #[Route('/', name: 'admin_review_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ReviewRepository $reviewRepository,
        PaginatorInterface $paginator,
        EntityManagerInterface $entityManager
    ): Response {
        $query = $reviewRepository->createQueryBuilder('r')
            ->orderBy('r.id', 'ASC');

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // Handle inline status change via POST
        if ($request->isMethod('POST') && $request->request->has('review_id') && $request->request->has('isApproved')) {
            $reviewId = $request->request->get('review_id');
            $newStatus = $request->request->get('isApproved');
            $review = $reviewRepository->find($reviewId);

            if ($review && in_array($newStatus, ['true', 'false'], true)) {
                $isApproved = $newStatus === 'true';
                $review->setIsApproved($isApproved);
                $entityManager->flush();
                $this->addFlash('success', $isApproved ? 'Review approved successfully.' : 'Review rejected successfully.');
                return $this->redirectToRoute('admin_review_index');
            }
        }

        return $this->render('admin/review/index.html.twig', [
            'reviews' => $pagination,
        ]);
    }

    /**
     * Approves a specific review.
     *
     * @param Request $request The HTTP request object for CSRF validation.
     * @param Review $review The review entity to approve.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response A redirect to the index page after approval.
     */
    #[Route('/{id}/approve', name: 'admin_review_approve', methods: ['POST'])]
    public function approve(Request $request, Review $review, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('approve' . $review->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $review->setIsApproved(true);
        $entityManager->flush();
        $this->addFlash('success', 'Review approved successfully.');
        return $this->redirectToRoute('admin_review_index');
    }

    /**
     * Rejects a specific review.
     *
     * @param Request $request The HTTP request object for CSRF validation.
     * @param Review $review The review entity to reject.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response A redirect to the index page after rejection.
     */
    #[Route('/{id}/reject', name: 'admin_review_reject', methods: ['POST'])]
    public function reject(Request $request, Review $review, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('reject' . $review->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $review->setIsApproved(false);
        $entityManager->flush();
        $this->addFlash('warning', 'Review rejected successfully.');
        return $this->redirectToRoute('admin_review_index');
    }

    /**
     * Deletes a specific review.
     *
     * @param Request $request The HTTP request object for CSRF validation.
     * @param Review $review The review entity to delete.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response A redirect to the index page after deletion.
     */
    #[Route('/{id}/delete', name: 'admin_review_delete', methods: ['POST'])]
    public function delete(Request $request, Review $review, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $review->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($review);
        $entityManager->flush();
        $this->addFlash('success', 'Review deleted successfully.');
        return $this->redirectToRoute('admin_review_index');
    }

    /**
     * Displays the details of a specific review.
     *
     * @param Review $review The review entity to display.
     *
     * @return Response The rendered view with review details.
     */
    #[Route('/{id}', name: 'admin_review_show', methods: ['GET'])]
    public function show(Review $review): Response
    {
        return $this->render('admin/review/show.html.twig', [
            'review' => $review,
        ]);
    }
}