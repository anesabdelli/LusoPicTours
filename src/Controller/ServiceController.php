<?php
namespace App\Controller;

use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/services')]
class ServiceController extends AbstractController
{
    #[Route(name: 'app_service_index')]
    public function index(ServiceRepository $serviceRepository): Response
    {
        $services = $serviceRepository->findBy(['isVisible' => true, 'isApproved' => true]);

        return $this->render('service/index.html.twig', [
            'services' => $services,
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
