<?php

// src/Controller/pro/ProServiceController.php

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

#[IsGranted('ROLE_USER')]
#[Route('pro/service')]
final class ProServiceController extends AbstractController
{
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

        /** @var User $user */
        $user = $this->getUser();

        // Get the professional profile id (int) from logged-in user
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createAccessDeniedException('Vous must have a professional profile.');
        }

        $professionalId = $professionalProfile->getId(); // int

        $query = $serviceRepository->findFilteredServicesForPro($filterData, $professionalId);

        $pagination = $paginator->paginate($query, $request->query->getInt('page', 1),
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


    #[Route('/new', name: 'app_pro_service_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        SendEmailService $sendEmailService
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createAccessDeniedException('Vous devez avoir un profil professionnel pour créer un service.');
        }

        $service = new Service();
        $form = $this->createForm(ProServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service->setProfessionalProfile($professionalProfile);
            $service->setIsApproved(null);

            $entityManager->persist($service);
            $entityManager->flush();

            // 🔔 Notify all admins
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    '🆕 Nouveau service à valider',
                    'service/admin_new_service_notification',
                    [
                        'service' => $service,
                        'professional' => $professionalProfile,
                    ]
                );
            }

            return $this->redirectToRoute('app_pro_service_index');
        }

        return $this->render('pro/service/checkout.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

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
