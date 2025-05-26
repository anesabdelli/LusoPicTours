<?php

namespace App\Controller\admin;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/review')]
// TODO: #[IsGranted('ROLE_ADMIN')]
class AdminReviewController extends AbstractController
{
    #[Route('/', name: 'admin_review_index')]
    public function index(Request $request, ReviewRepository $reviewRepository, PaginatorInterface $paginator): Response
    {
        $query = $reviewRepository->createQueryBuilder('r')
            ->orderBy('r.id', 'ASC');

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            12
        );

        return $this->render('admin/review/index.html.twig', [
            'reviews' => $pagination,
        ]);
    }

    #[Route('/{id}/approve', name: 'admin_review_approve')]
    public function approve(Review $review, EntityManagerInterface $em): Response
    {
        $review->setIsApproved(true);
        $em->flush();

        $this->addFlash('success', 'Avis approuvé.');
        return $this->redirectToRoute('admin_review_index');
    }

    #[Route('/{id}/reject', name: 'admin_review_reject')]
    public function reject(Review $review, EntityManagerInterface $em): Response
    {
        $review->setIsApproved(false);
        $em->flush();

        $this->addFlash('warning', 'Avis rejeté.');
        return $this->redirectToRoute('admin_review_index');
    }

    #[Route('/{id}/delete', name: 'admin_review_delete')]
    public function delete(Review $review, EntityManagerInterface $em): Response
    {
        $em->remove($review);
        $em->flush();

        $this->addFlash('danger', 'Avis supprimé.');
        return $this->redirectToRoute('admin_review_index');
    }

    #[Route('/{id}', name: 'admin_review_show', methods: ['GET'])]
    public function show(Review $review): Response
    {
        return $this->render('admin/review/show.html.twig', [
            'review' => $review,
        ]);
    }

}
