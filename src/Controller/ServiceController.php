<?php

namespace App\Controller;

use App\Entity\Service;
use App\Repository\ServiceRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ServiceController extends AbstractController
{
    #[Route(path:'/services', name: 'app_service_index')]
    #[IsGranted('ROLE_USER')]
    public function index(
        ServiceRepository $serviceRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        $query = $serviceRepository->createQueryBuilder('s')
            ->where('s.isVisible = true')
            ->andWhere('s.isApproved = true')
            ->orderBy('s.id', 'ASC');

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        // Add average rating & total reviews to each service
        foreach ($pagination as $service) {
            $approvedReviews = $service->getApprovedReviews();
            $total = count($approvedReviews);
            $avg = $total > 0 ? array_sum(array_map(fn($r) => $r->getRating(), $approvedReviews)) / $total : null;

            // We attach these as virtual properties using Symfony's PropertyAccess component or direct array
            $service->averageRating = $avg;
            $service->reviewCount = $total;
        }

        if ($request->query->get('from') === 'booking') {
            $this->addFlash('success', 'Select a service to start your booking.');
            return $this->redirectToRoute('app_service_index');
        }

        return $this->render('service/index.html.twig', [
            'services' => $pagination,
        ]);
    }

    #[Route('service/{id}', name: 'app_service_show', requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function show(Request $request, int $id, ServiceRepository $serviceRepository): Response
    {
        $service = $serviceRepository->find($id);

        if (!$service || !$service->isVisible() || !$service->isApproved()) {
            throw $this->createNotFoundException('Service not found');
        }

        $approvedReviews = $service->getApprovedReviews();
        $total = count($approvedReviews);
        $avg = $total > 0 ? array_sum(array_map(fn($r) => $r->getRating(), $approvedReviews)) / $total : null;

        $service->averageRating = $avg;
        $service->reviewCount = $total;

        $showReviews = $request->query->getBoolean('showReviews', false);

        return $this->render('service/show.html.twig', [
            'service' => $service,
            'reviews' => $approvedReviews,
            'showReviews' => $showReviews,
        ]);
    }

    #[Route('/service/{id}/reviews', name: 'app_service_reviews')]
    #[IsGranted('ROLE_USER')]
    public function reviews(Service $service): Response
    {
        $reviews = [];

        foreach ($service->getBookings() as $booking) {
            $review = $booking->getReview();
            if ($review && $review->isApproved()) {
                $reviews[] = $review;
            }
        }

        return $this->render('review/show.html.twig', [
            'service' => $service,
            'reviews' => $reviews,
        ]);
    }

}
