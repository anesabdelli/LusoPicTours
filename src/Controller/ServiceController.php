<?php

namespace App\Controller;

use App\Repository\ServiceRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/services')]
class ServiceController extends AbstractController
{
    #[Route(name: 'app_service_index')]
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

        if ($request->query->get('from') === 'booking') {
            $this->addFlash('success', 'Select a service to start your booking.');
            return $this->redirectToRoute('app_service_index');
        }


        return $this->render('service/index.html.twig', [
            'services' => $pagination,
        ]);
    }

    #[Route('/{id}', name: 'app_service_show', requirements: ['id' => '\d+'])]
    public function show(int $id, ServiceRepository $serviceRepository): Response
    {
        $service = $serviceRepository->find($id);

        if (!$service || !$service->isVisible() || !$service->isApproved()) {
            throw $this->createNotFoundException('Service not found');
        }

        return $this->render('service/show.html.twig', [
            'service' => $service,
        ]);
    }
}
