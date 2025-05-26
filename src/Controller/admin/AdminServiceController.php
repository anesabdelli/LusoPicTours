<?php

namespace App\Controller\admin;

use App\Entity\Service;
use App\Form\admin\AdminServiceFormType;
use App\Form\admin\AdminServiceRejectionFormType;
use App\Form\admin\AdminServiceSearchFilterFormType;
use App\Model\ServiceFilterData;
use App\Repository\ServiceRepository;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
// TODO : gestion des roles
// #[IsGranted('ROLE_ADMIN')]
#[Route('/admin/service')]
class AdminServiceController extends AbstractController
{
    #[Route('/', name: 'admin_service_index')]
    public function index(Request $request, ServiceRepository $serviceRepository, PaginatorInterface $paginator): Response
    {
        $filterData = new ServiceFilterData();

        // Prepare service type choices dynamically
        $serviceTypes = $serviceRepository->findDistinctServiceTypes();
        $serviceTypeChoices = array_combine($serviceTypes, $serviceTypes);

        // Create filter form with admin-specific options
        $form = $this->createForm(AdminServiceSearchFilterFormType::class, $filterData, [
            'service_type_choices' => $serviceTypeChoices,
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        // Admin query includes all filters: type, visibility, professional, etc.
        $query = $serviceRepository->findFilteredServicesForAdmin($filterData);

        // Paginate results
        $pagination = $paginator->paginate($query, $request->query->getInt('page', 1),
            12,
            [
              'wrap-queries' => true,
              'useOutputWalkers' => true,
            ]
        );

        return $this->render('admin/service/index.html.twig', [
            'services' => $pagination,
            'filterForm' => $form->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }


    #[Route('/{id}', name: 'admin_service_show', methods: ['GET'])]
    public function show(Request $request, Service $service): Response
    {
        $stats = $service->getReviewStats();

        return $this->render('admin/service/show.html.twig', [
            'service' => $service,
            'averageRating' => $stats['averageRating'],
            'reviewCount' => $stats['reviewCount'],
            'reviews' => $service->getApprovedReviews(),
            'showReviews' => $request->query->getBoolean('showReviews', false),
        ]);
    }


    #[Route('/{id}/edit', name: 'admin_service_edit')]
    public function edit(Request $request, Service $service, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AdminServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/edit.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_service_delete')]
    public function delete(Service $service, EntityManagerInterface $em): Response
    {
        $em->remove($service);
        $em->flush();
        return $this->redirectToRoute('admin_service_index');
    }

    #[Route('/{id}/toggle-visibility', name: 'admin_service_toggle_visibility')]
    public function toggleVisibility(Service $service, EntityManagerInterface $em): Response
    {
        $service->setIsVisible(!$service->isVisible());
        $em->flush();
        return $this->redirectToRoute('admin_service_index');
    }

    #[Route('/{id}/toggle-approval', name: 'admin_service_toggle_approval')]
    public function toggleApproval(
        Service $service,
        EntityManagerInterface $em,
        SendEmailService $sendEmailService
    ): Response {
        $wasApproved = $service->isApproved();
        $service->setIsApproved(!$wasApproved);
        $em->flush();

        if (!$wasApproved && $service->isApproved()) {
            $professionalProfile = $service->getProfessionalProfile();
            $user = $professionalProfile?->getUserProfile();

            if ($user && $user->getEmail()) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $user->getEmail(),
                    'Votre service a été approuvé !',
                    'service/confirmed',
                    ['service' => $service]
                );
            }
        }

        return $this->redirectToRoute('admin_service_index');
    }

    #[Route('/{id}/reject', name: 'admin_service_reject')]
    public function reject(
        Request $request,
        Service $service,
        EntityManagerInterface $em,
        SendEmailService $sendEmailService
    ): Response {
        $form = $this->createForm(AdminServiceRejectionFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $rejectionReason = $data['rejectionReason'] ?? null;

            $service->setIsApproved(false);
            $service->setIsVisible(false);
            $em->flush();

            $professionalProfile = $service->getProfessionalProfile();
            $user = $professionalProfile?->getUserProfile();

            if ($user && $user->getEmail()) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $user->getEmail(),
                    'Votre service a été refusé',
                    'service/rejected',
                    [
                        'service' => $service,
                        'rejectionReason' => $rejectionReason
                    ]
                );
            }

            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/reject.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }


}
