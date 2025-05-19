<?php

namespace App\Controller\admin;

use App\Entity\ProfessionalProfile;
use App\Entity\User;
use App\Form\AdminProfessionalProfileType;
use App\Repository\ProfessionalProfileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\SendEmailService; // add your email service

#[Route('/admin/professional_profile')]
// TODO : uncomment #[IsGranted('ROLE_ADMIN')]
class AdminProfessionalProfileController extends AbstractController
{
    #[Route('/', name: 'admin_professional_profile_index')]
    public function index(Request $request, ProfessionalProfileRepository $repository, PaginatorInterface $paginator): Response
    {
        $query = $repository->createQueryBuilder('p')
            ->orderBy('p.id', 'ASC');

        $profiles = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('admin/professional_profile/index.html.twig', [
            'profiles' => $profiles,
        ]);
    }

    #[Route('/{id}', name: 'admin_professional_profile_show', methods: ['GET'])]
    public function show(ProfessionalProfile $professionalProfile): Response
    {
        return $this->render('admin/professional_profile/show.html.twig', [
            'profile' => $professionalProfile,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_professional_profile_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        ProfessionalProfile $professionalProfile,
        EntityManagerInterface $em,
        SendEmailService $sendEmailService
    ): Response {
        $originalStatus = $professionalProfile->getStatus();

        $form = $this->createForm(AdminProfessionalProfileType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Si le status est "rejeté" (false), on rend le profil invisible
            if ($professionalProfile->getStatus() === false) {
                $professionalProfile->setIsVisible(false);
            }

            $em->flush();

            // Notifier si le status a changé
            if ($originalStatus !== $professionalProfile->getStatus()) {
                $this->notifyStatusChange($professionalProfile, $sendEmailService);
            }

            $this->addFlash('success', 'Profil professionnel mis à jour avec succès.');

            return $this->redirectToRoute('admin_professional_profile_index');
        }

        return $this->render('admin/professional_profile/edit.html.twig', [
            'profile' => $professionalProfile,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_professional_profile_delete', methods: ['POST'])]
    public function delete(Request $request, ProfessionalProfile $professionalProfile, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$professionalProfile->getId(), $request->request->get('_token'))) {
            $em->remove($professionalProfile);
            $em->flush();

            $this->addFlash('danger', 'Profil professionnel supprimé.');
        }

        return $this->redirectToRoute('admin_professional_profile_index');
    }

    private function notifyStatusChange(ProfessionalProfile $profile, SendEmailService $sendEmailService): void
    {
        /** @var User $user */
        $user = $profile->getUserProfile();

        $statusText = match ($profile->getStatus()) {
            null => 'En attente',
            true => 'Approuvé',
            false => 'Refusé',
        };

        $sendEmailService->send(
            'no-reply@lusopictours.com',
            $user->getEmail(),
            'Changement de statut de votre profil professionnel',
            'professional_profile/professional_profile_status_change',
            [
                'user' => $user,
                'profile' => $profile,
                'status' => $statusText,
            ]
        );
    }
}
