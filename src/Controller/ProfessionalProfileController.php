<?php

namespace App\Controller;

use App\Entity\ProfessionalProfile;
use App\Entity\User;
use App\Form\ProfessionalProfileType;
use App\Repository\ProfessionalProfileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/professional/profile')]
final class ProfessionalProfileController extends AbstractController
{
    #[Route('/new', name: 'app_professional_profile_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser();

        /** @var User $user */
        if ($user->getProfessionalProfile()) {
            $this->addFlash('warning', 'You already have a professional profile.');
            return $this->redirectToRoute('app_dashboard');
        }

        $professionalProfile = new ProfessionalProfile();
        $professionalProfile->setUserProfile($user);

        $form = $this->createForm(ProfessionalProfileType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($professionalProfile);
            $entityManager->flush();

            $this->addFlash('success', 'Professional profile created successfully!');
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('professional_profile/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/me/edit', name: 'app_professional_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Security $security, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $security->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            $this->addFlash('warning', 'You don\'t have a professional profile to edit.');
            return $this->redirectToRoute('app_dashboard');
        }

        $form = $this->createForm(ProfessionalProfileType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Profile updated successfully.');
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('professional_profile/edit.html.twig', [
            'professional_profile' => $professionalProfile,
            'form' => $form->createView(),
        ]);
    }


    // TODO : keep it or delete it
    #[Route('/me/delete', name: 'app_professional_profile_delete', methods: ['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        /** @var User $user */
        $user = $security->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createNotFoundException('No professional profile found.');
        }

        if ($this->isCsrfTokenValid('delete' . $professionalProfile->getId(), $request->get('_token'))) {
            $entityManager->remove($professionalProfile);
            $entityManager->flush();
            $this->addFlash('success', 'Your professional profile has been deleted.');
        } else {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        return $this->redirectToRoute('app_dashboard');
    }


}
