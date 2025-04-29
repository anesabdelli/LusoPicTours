<?php

namespace App\Controller\pro;

use App\Entity\Service;
use App\Entity\User;
use App\Form\pro\ProServiceFormType;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

##[IsGranted('ROLE_PRO')]
<<<<<<< Updated upstream:src/Controller/ServiceController.php
#[Route('/service')]
final class ServiceController extends AbstractController{
=======
#[IsGranted('ROLE_USER')]
#[Route('pro/service')]
final class ProServiceController extends AbstractController{
>>>>>>> Stashed changes:src/Controller/pro/ProServiceController.php
    #[Route(name: 'app_service_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        // recuperer les services lies au prestataire connecte uniquement
        $services = $serviceRepository->findBy(['professionalProfile' => $professionalProfile]);

        return $this->render('pro/service/index.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/new', name: 'app_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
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
            // ✅ Lier automatiquement le prestataire connecté
            $service->setProfessionalProfile($professionalProfile);
            $service->setIsApproved(false);

            $entityManager->persist($service);
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('pro/service/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_service_show', methods: ['GET'])]
    public function show(Service $service): Response
    {
        return $this->render('pro/service/show.html.twig', [
            'service' => $service,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProServiceFormType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('pro/service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_service_delete', methods: ['POST'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$service->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($service);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
    }
}
