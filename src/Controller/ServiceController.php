<?php

namespace App\Controller;


use App\Entity\Service;
use App\Form\AbstractSearchFilterFormType;
use App\Form\ServiceSearchFilterFormType;
use App\Model\ServiceFilterData;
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
        // Step 1: Fetch distinct service types for filter
        $serviceTypes = $serviceRepository->findDistinctServiceTypes();
        $serviceTypeChoices = array_combine($serviceTypes, $serviceTypes);

        // Step 2: Create the form and handle request
        $filterData = new ServiceFilterData();
        $filterForm = $this->createForm(ServiceSearchFilterFormType::class, $filterData, [
            'service_type_choices' => $serviceTypeChoices,
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        // Step 3: Pass the filter data object to the repository method
        $query = $serviceRepository->findFilteredServicesForUser($filterData);

        // Step 4: Paginate and render
        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        // Calculate ratings for each service and pass them to the template
        foreach ($pagination as $service) {
            $service->averageRating = $service->getAverageRating();  // Add average rating
            $service->reviewCount = $service->getReviewCount();      // Add review count
        }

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

        // Get the showReviews parameter from the query string (set to true if exists)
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
