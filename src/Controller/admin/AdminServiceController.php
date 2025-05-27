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
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing service-related actions for administrators.
 *
 * Handles listing, viewing, editing, deleting, and approving/rejecting services, with inline status and visibility editing.
 * Access is restricted to users with the ROLE_ADMIN role.
 *
 * @Route("/admin/service")
 */
#[Route('/admin/service')]
#[IsGranted('ROLE_ADMIN')]
final class AdminServiceController extends AbstractController
{
    /**
     * Displays a paginated list of services with filtering and inline status/visibility editing.
     *
     * @param Request $request The HTTP request object.
     * @param ServiceRepository $serviceRepository Repository for service entities.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of services and filter form.
     */
    #[Route('/', name: 'admin_service_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ServiceRepository $serviceRepository,
        PaginatorInterface $paginator,
        EntityManagerInterface $entityManager
    ): Response {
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
        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // Handle inline approval status change via POST
        if ($request->isMethod('POST') && $request->request->has('service_id')) {
            $serviceId = $request->request->get('service_id');
            $service = $serviceRepository->find($serviceId);

            if ($service) {
                // Handle approval status change
                if ($request->request->has('isApproved')) {
                    $newApprovalStatus = $request->request->get('isApproved');
                    if (in_array($newApprovalStatus, ['true', 'false', 'pending'], true)) {
                        $isApproved = $newApprovalStatus === 'true' ? true : ($newApprovalStatus === 'false' ? false : null);
                        $service->setIsApproved($isApproved);
                        $entityManager->flush();
                        $this->addFlash('success', 'Service approval status updated successfully.');
                        return $this->redirectToRoute('admin_service_index');
                    }
                }

                // Handle visibility change
                if ($request->request->has('isVisible')) {
                    $newVisibilityStatus = $request->request->get('isVisible');
                    if (in_array($newVisibilityStatus, ['true', 'false'], true)) {
                        $isVisible = $newVisibilityStatus === 'true';
                        $service->setIsVisible($isVisible);
                        $entityManager->flush();
                        $this->addFlash('success', 'Service visibility updated successfully.');
                        return $this->redirectToRoute('admin_service_index');
                    }
                }
            }
        }

        return $this->render('admin/service/index.html.twig', [
            'services' => $pagination,
            'filterForm' => $form->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Displays the details of a specific service, including its reviews.
     *
     * @param Request $request The HTTP request object.
     * @param Service $service The service entity to display.
     *
     * @return Response The rendered view with service details and reviews.
     */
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

    /**
     * Edits a specific service.
     *
     * @param Request $request The HTTP request object.
     * @param Service $service The service entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the edit form or a redirect on success.
     */
    #[Route('/{id}/edit', name: 'admin_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AdminServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Service updated successfully.');
            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/edit.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }

    /**
     * Deletes a specific service.
     *
     * @param Service $service The service entity to delete.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param Request $request The HTTP request object for CSRF validation.
     *
     * @return Response A redirect to the index page after deletion.
     */
    #[Route('/{id}/delete', name: 'admin_service_delete', methods: ['POST'])]
    public function delete(Service $service, EntityManagerInterface $entityManager, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $service->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($service);
        $entityManager->flush();
        $this->addFlash('success', 'Service deleted successfully.');
        return $this->redirectToRoute('admin_service_index');
    }

    /**
     * Toggles the approval status of a service and notifies the professional.
     *
     * @param Service $service The service entity to toggle approval for.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param SendEmailService $sendEmailService Service to send email notifications.
     * @param Request $request The HTTP request object for CSRF validation.
     *
     * @return Response A redirect to the index page after toggling approval.
     */
    #[Route('/{id}/toggle-approval', name: 'admin_service_toggle_approval', methods: ['POST'])]
    public function toggleApproval(
        Service $service,
        EntityManagerInterface $entityManager,
        SendEmailService $sendEmailService,
        Request $request
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_approval' . $service->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $wasApproved = $service->isApproved();
        $service->setIsApproved(!$wasApproved);
        $entityManager->flush();

        if (!$wasApproved && $service->isApproved()) {
            $professionalProfile = $service->getProfessionalProfile();
            $user = $professionalProfile?->getUserProfile();

            if ($user && $user->getEmail()) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $user->getEmail(),
                    'Your service has been approved!',
                    'service/confirmed',
                    ['service' => $service]
                );
            }
        }

        $this->addFlash('success', 'Service approval status updated successfully.');
        return $this->redirectToRoute('admin_service_index');
    }

    /**
     * Rejects a service with an optional rejection reason and notifies the professional.
     *
     * @param Request $request The HTTP request object.
     * @param Service $service The service entity to reject.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param SendEmailService $sendEmailService Service to send email notifications.
     *
     * @return Response The rendered rejection form or a redirect on success.
     */
    #[Route('/{id}/reject', name: 'admin_service_reject', methods: ['GET', 'POST'])]
    public function reject(
        Request $request,
        Service $service,
        EntityManagerInterface $entityManager,
        SendEmailService $sendEmailService
    ): Response {
        $form = $this->createForm(AdminServiceRejectionFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $rejectionReason = $data['rejectionReason'] ?? null;

            $service->setIsApproved(false);
            $service->setIsVisible(false);
            $entityManager->flush();

            $professionalProfile = $service->getProfessionalProfile();
            $user = $professionalProfile?->getUserProfile();

            if ($user && $user->getEmail()) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $user->getEmail(),
                    'Your service has been rejected',
                    'service/rejected',
                    [
                        'service' => $service,
                        'rejectionReason' => $rejectionReason,
                    ]
                );
            }

            $this->addFlash('success', 'Service rejected successfully.');
            return $this->redirectToRoute('admin_service_index');
        }

        return $this->render('admin/service/reject.html.twig', [
            'form' => $form->createView(),
            'service' => $service,
        ]);
    }
}