<?php

namespace App\Controller\pro;

use App\Entity\Service;
use App\Entity\ServiceImage;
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
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route(path: '/pro/service')]
#[IsGranted('ROLE_USER')]
final class ProServiceController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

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

        $user = $this->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createAccessDeniedException('You must have a professional profile.');
        }

        $query = $serviceRepository->findFilteredServicesForPro($filterData, $professionalProfile->getId());

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            12,
            ['wrap-queries' => true, 'useOutputWalkers' => true]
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

            $imageFiles = $form->get('serviceImages')->getData();
            if ($imageFiles) {
                foreach ($imageFiles as $imageFile) {
                    if ($imageFile instanceof UploadedFile) {
                        $imageName = md5(uniqid()) . '.' . $imageFile->guessExtension();
                        $imageFile->move(
                            $this->getParameter('service_images_directory'),
                            $imageName
                        );
                        $newImage = new ServiceImage();
                        $newImage->setImageUrl($imageName);
                        $newImage->setService($service);
                        $service->addServiceImage($newImage);
                    }
                }
            }

            $entityManager->persist($service);
            $entityManager->flush();

            foreach ($userRepository->findByRole('ROLE_ADMIN') as $admin) {
                $sendEmailService->send(
                    'no-reply@lusopictours.com',
                    $admin->getEmail(),
                    '🆕 New Service to Validate',
                    'service/admin_new_service_notification',
                    ['service' => $service, 'professional' => $professionalProfile]
                );
            }

            $this->addFlash('success', 'Service created successfully.');
            return $this->redirectToRoute('app_pro_service_index');
        }

        return $this->render('pro/service/new.html.twig', [
            'service' => $service,
            'form' => $form->createView(),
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
            'reviews' => $service->getApprovedReviews(),
            'showReviews' => $request->query->getBoolean('showReviews', false),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_pro_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $this->logger->info('Edit action called for service ID: ' . $service->getId());

        if ($service->getProfessionalProfile()?->getUserProfile() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ProServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->logger->info('Form submitted for service ID: ' . $service->getId());
            if ($form->isValid()) {
                $this->logger->info('Form is valid for service ID: ' . $service->getId());

                $imageFiles = $form->get('serviceImages')->getData();
                if ($imageFiles) {
                    foreach ($imageFiles as $imageFile) {
                        if ($imageFile instanceof UploadedFile) {
                            $imageName = md5(uniqid()) . '.' . $imageFile->guessExtension();
                            $imageFile->move(
                                $this->getParameter('service_images_directory'),
                                $imageName
                            );
                            $newImage = new ServiceImage();
                            $newImage->setImageUrl($imageName);
                            $newImage->setService($service);
                            $service->addServiceImage($newImage);
                        }
                    }
                }

                $entityManager->flush();
                $this->addFlash('success', 'Service updated successfully.');

                return $this->redirectToRoute('app_pro_service_index');
            } else {
                $this->logger->warning('Form is invalid for service ID: ' . $service->getId());
                foreach ($form->getErrors(true) as $error) {
                    $this->addFlash('danger', $error->getMessage());
                }
            }
        }

        return $this->render('pro/service/edit.html.twig', [
            'service' => $service,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete-image/{imageId}', name: 'app_pro_service_delete_image', methods: ['POST'])]
    public function deleteImage(Request $request, Service $service, int $imageId, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->logger->info("Attempting to delete image ID: $imageId for service ID: {$service->getId()}");

        if ($service->getProfessionalProfile()?->getUserProfile() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Access denied'], 403);
        }

        $image = $entityManager->getRepository(ServiceImage::class)->find($imageId);
        if ($image && $image->getService() === $service) {
            $filePath = $this->getParameter('service_images_directory') . '/' . $image->getImageUrl();
            if (file_exists($filePath)) {
                unlink($filePath);
                $this->logger->info("Deleted image file: $filePath");
            }
            $service->removeServiceImage($image);
            $entityManager->remove($image);
            $entityManager->flush();
            return new JsonResponse(['success' => true]);
        }

        $this->logger->error("Image ID: $imageId not found or not linked to service ID: {$service->getId()}");
        return new JsonResponse(['error' => 'Image not found'], 404);
    }

    #[Route('/{id}', name: 'app_pro_service_delete', methods: ['POST'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        if ($service->getProfessionalProfile()?->getUserProfile() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        foreach ($service->getServiceImages() as $image) {
            $filePath = $this->getParameter('service_images_directory') . '/' . $image->getImageUrl();
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $entityManager->remove($image);
        }

        $entityManager->remove($service);
        $entityManager->flush();

        $this->addFlash('success', 'Service deleted successfully.');
        return $this->redirectToRoute('app_pro_service_index');
    }
}