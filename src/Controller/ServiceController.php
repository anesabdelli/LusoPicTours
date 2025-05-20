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
    public function index(ServiceRepository $serviceRepository, PaginatorInterface $paginator, Request $request): Response
    {
        $serviceTypes = $serviceRepository->findDistinctServiceTypes();
        $serviceTypeChoices = array_combine($serviceTypes, $serviceTypes);

        $filterData = new ServiceFilterData();
        $filterForm = $this->createForm(ServiceSearchFilterFormType::class, $filterData, [
            'service_type_choices' => $serviceTypeChoices,
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        $query = $serviceRepository->findFilteredServicesForUser($filterData);

        $pagination = $paginator->paginate($query, $request->query->getInt('page', 1), 12, [
            'wrap-queries' => true,
            'useOutputWalkers' => true,
            'template' => 'Pagination/pagination.html.twig',
        ]);

        return $this->render('service/index.html.twig', [
            'services' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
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

        $stats = $service->getReviewStats();

        return $this->render('service/show.html.twig', [
            'service' => $service,
            'averageRating' => $stats['averageRating'],
            'reviewCount' => $stats['reviewCount'],
            'reviews' => $service->getApprovedReviews(),
            'showReviews' => $request->query->getBoolean('showReviews', false),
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