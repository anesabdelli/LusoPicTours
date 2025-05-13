<?php

namespace App\Controller;


use App\Entity\Service;
use App\Form\AbstractSearchFilterFormType;
use App\Form\ServiceSearchFilterFormType;
use App\Repository\ServiceRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ServiceController extends AbstractController
{
    #[Route('/services', name: 'app_service_index')]
    #[IsGranted('ROLE_USER')]
    public function index(
        ServiceRepository $serviceRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        $filterForm = $this->createForm(ServiceSearchFilterFormType::class);
        $filterForm->handleRequest($request);

        // Base query
        $query = $serviceRepository->createQueryBuilder('s')
            ->where('s.isVisible = true')
            ->andWhere('s.isApproved = true')
            ->orderBy('s.id', 'ASC');

        // Apply keyword filter if provided
        $keywords = $filterForm->get('keywords')->getData();
        if ($keywords) {
            $query->andWhere('s.title LIKE :keywords OR s.description LIKE :keywords')
                ->setParameter('keywords', '%' . $keywords . '%');
        }

        // Apply location filter if provided (you may need to adjust this part based on your data structure)
        $location = $filterForm->get('location')->getData();
        if ($location) {
            $query->andWhere('s.location LIKE :location')
                ->setParameter('location', '%' . $location . '%');
        }

        // Pagination
        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        // Return the view
        return $this->render('service/index.html.twig', [
            'services' => $pagination,
            'filterForm' => $filterForm->createView(),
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
