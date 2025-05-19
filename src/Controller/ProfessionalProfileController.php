<?php

namespace App\Controller;

use App\Entity\ProfessionalProfile;
use App\Entity\User;
use App\Form\ProfessionalProfileFormType;
use App\Repository\UserRepository;
use App\Repository\ServiceRepository;
use App\Service\SendEmailService;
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
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security,
        UserRepository $userRepository,
        SendEmailService $sendEmailService
    ): Response {
        /** @var User $user */
        $user = $security->getUser();

        if ($user->getProfessionalProfile()) {
            $this->addFlash('warning', 'You already have a professional profile.');
            return $this->redirectToRoute('app_profile');
        }

        $professionalProfile = new ProfessionalProfile();
        $professionalProfile->setUserProfile($user);
        $professionalProfile->setIsVisible(true); // default visible

        $form = $this->createForm(ProfessionalProfileFormType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($professionalProfile);
            $entityManager->flush();

            // Notify admins of new profile
            $admins = $userRepository->findByRole('ROLE_ADMIN');
            foreach ($admins as $admin) {
                $sendEmailService->send(
                    'no-reply@ezcare.com',
                    $admin->getEmail(),
                    'New Professional Profile Submitted',
                    'professional_profile/new_pro_profile_notification',
                    [
                        'user' => $user,
                        'professionalProfile' => $professionalProfile,
                    ]
                );
            }

            $this->addFlash('success', 'Your professional profile has been submitted and will be reviewed by our team.');
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('professional_profile/new.html.twig', [
            'form' => $form,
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

        $form = $this->createForm(ProfessionalProfileFormType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Profile updated successfully.');
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('professional_profile/edit.html.twig', [
            'professional_profile' => $professionalProfile,
            'form' => $form,
        ]);
    }

    #[Route('/me/toggle-visibility', name: 'app_professional_profile_toggle_visibility', methods: ['POST'])]
    public function toggleVisibility(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security,
        SendEmailService $sendEmailService,
        UserRepository $userRepository
    ): Response {
        /** @var User $user */
        $user = $security->getUser();
        $professionalProfile = $user->getProfessionalProfile();

        if (!$professionalProfile) {
            throw $this->createNotFoundException('No professional profile found.');
        }

        if (!$this->isCsrfTokenValid('toggle_visibility' . $professionalProfile->getId(), $request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $newVisibility = !$professionalProfile->isVisible();
        $professionalProfile->setIsVisible($newVisibility);

        // Update related services visibility
        foreach ($professionalProfile->getServices() as $service) {
            $service->setIsVisible($newVisibility);
        }

        $entityManager->flush();

        // Notify admins
        $admins = $userRepository->findByRole('ROLE_ADMIN');
        foreach ($admins as $admin) {
            $sendEmailService->send(
                'no-reply@ezcare.com',
                $admin->getEmail(),
                $newVisibility ? 'Professional Account Reactivated' : 'Professional Account Deactivated',
                'professional_profile/account_visibility_changed',
                [
                    'user' => $user,
                    'professionalProfile' => $professionalProfile,
                    'isVisible' => $newVisibility
                ]
            );
        }

        $this->addFlash('success', $newVisibility ? 'Your account has been reactivated.' : 'Your account has been deactivated.');
        return $this->redirectToRoute('app_profile');
    }

}
