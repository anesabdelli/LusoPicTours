<?php

namespace App\Controller\pro;

use App\Entity\Service;
use App\Entity\User;
use App\Form\pro\ProServiceFormType;
use App\Form\pro\ProServiceSearchFilterFormType;
use App\Model\ServiceFilterData;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing professional services.
 *
 * This controller handles CRUD operations for services from the professional's perspective,
 * including listing, creating, viewing, editing, and deleting services, with access restricted
 * to authenticated users with a professional profile.
 *
 */
#[Route(path: "/pro/service")]
#[IsGranted('ROLE_USER')]
final class ProServiceController extends AbstractController
{
    /**
     * Displays a paginated list of services for the authenticated professional.
     *
     * This action allows the professional to view and filter their services based on various criteria.
     * It supports pagination and dynamic service type filtering.
     *
     * @param Request $request The HTTP request object.
     * @param ServiceRepository $serviceRepository Repository for accessing service data.
     * @param PaginatorInterface $paginator Service for paginating query results.
     *
     * @return Response The rendered view with the list of services and filter form.
     */
    #[Route(name: 'app_pro_service_index', methods: ['GET'])]
    public function index(Request $request, ServiceRepository $serviceRepository, PaginatorInterface $paginator): Response
    {
        $filterData = new ServiceFilterData();

        $serviceTypes = $serviceRepository->findDistinctServiceTypes();
        $serviceTypeChoices = array_combine($serviceTypes, $serviceTypes);

        $form = $this->createForm(ProServiceSearchFilterFormType::class, $filterData, [
            'service_type_choices' => $serviceTypeChoices,
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        /** @var User $user The authenticated user */
        $user = $this->getUser();

        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createAccessDeniedException('You must have a professional profile.');
        }

        $professionalId = $professionalProfile->getId();

        $query = $serviceRepository->findFilteredServicesForPro($filterData, $professionalId);

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            12,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        return $this->render('pro/service/index.html.twig', [
            'services' => $pagination,
            'filterForm' => $form->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Creates a new service for the authenticated professional.
     *
     * This action provides a form for creating a new service, associates it with the professional's profile,
     * and notifies admins via email. The service is initially set as unapproved.
     *
     * @param Request $request The HTTP request object.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param UserRepository $userRepository Repository for accessing user data.
     * @param SendEmailService $sendEmailService Service for sending email notifications.
     *
     * @return Response The rendered form or a redirect response upon successful creation.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException If the user lacks a professional profile.
     */
    #[Route('/new', name: 'app_pro_service_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        SendEmailService $sendEmailService
    ): Response {
        /** @var User $user The authenticated user */
        $user = $this->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createAccessDeniedException('You must have a professional profile to create a service.');
        }

        $service = new Service();
        $form = $this->createForm(ProServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service->setProfessionalProfile($professionalProfile);
            $service->setIsApproved(null);

            $entityManager->persist($service);
            $entityManager->flush();

            // Notify all admins
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    '🆕 New Service to Validate',
                    'service/admin_new_service_notification',
                    [
                        'service' => $service,
                        'professional' => $professionalProfile,
                    ]
                );
            }

            return $this->redirectToRoute('app_pro_service_index');
        }

        return $this->render('pro/service/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    /**
     * Displays the details of a specific service.
     *
     * This action renders the details of a service, including review statistics and approved reviews,
     * ensuring that only the associated professional can view it.
     *
     * @param Request $request The HTTP request object.
     * @param Service $service The service entity to display.
     *
     * @return Response The rendered view with service details and reviews.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException If the authenticated user is not the service's professional.
     */
    #[Route('/{id}', name: 'app_pro_service_show', methods: ['GET'])]
    public function show(Request $request, Service $service): Response
    {
        if ($service->getProfessionalProfile()?->getUserProfile() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $stats = $service->getReviewStats();

        return $this->render('pro/service/show.html.twig', [
            'service' => $service,
            'averageRating' => $stats['averageRating'],
            'reviewCount' => $stats['reviewCount'],
            'reviews' => $service->getApprovedReviews(),
            'showReviews' => $request->query->getBoolean('showReviews', false),
        ]);
    }

    /**
     * Edits an existing service for the authenticated professional.
     *
     * This action provides a form for editing a service's details and persists changes to the database.
     *
     * @param Request $request The HTTP request object.
     * @param Service $service The service entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered form or a redirect response upon successful update.
     */
    #[Route('/{id}/edit', name: 'app_pro_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_pro_service_index');
        }

        return $this->render('pro/service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    /**
     * Deletes a specific service.
     *
     * This action removes a service from the database after CSRF token validation and user confirmation.
     *
     * @param Request $request The HTTP request object containing the CSRF token.
     * @param Service $service The service entity to delete.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response A redirect response to the service index page.
     */
    #[Route('/{id}', name: 'app_pro_service_delete', methods: ['POST'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($service);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_pro_service_index');
    }
}