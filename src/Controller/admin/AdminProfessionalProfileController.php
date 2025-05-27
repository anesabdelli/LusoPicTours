<?php

namespace App\Controller\admin;

use App\Entity\ProfessionalProfile;
use App\Form\admin\AdminProfessionalProfileFormType;
use App\Form\admin\AdminProfessionalProfileSearchFilterFormType;
use App\Model\ProfessionalProfileFilterData;
use App\Repository\ProfessionalProfileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\SendEmailService;

#[Route('/admin/professional_profile')]
#[IsGranted('ROLE_ADMIN')]
final class AdminProfessionalProfileController extends AbstractController
{
    public function __construct(
        private SendEmailService $sendEmailService
    ) {}

    #[Route('/', name: 'admin_professional_profile_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ProfessionalProfileRepository $repository,
        PaginatorInterface $paginator,
        EntityManagerInterface $entityManager
    ): Response {
        $filterData = new ProfessionalProfileFilterData();
        $filterForm = $this->createForm(AdminProfessionalProfileSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        $queryBuilder = $repository->findFilteredProfilesForAdmin($filterData);

        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        if ($request->isMethod('POST') && $request->request->has('profile_id')) {
            $profileId = $request->request->get('profile_id');
            $profile = $repository->find($profileId);

            if ($profile) {
                if ($request->request->has('status')) {
                    $newStatus = $request->request->get('status');
                    if (in_array($newStatus, ['true', 'false'], true)) {
                        $status = $newStatus === 'true';
                        $profile->setStatus($status);
                        if (!$status) {
                            $profile->setIsVisible(false);
                        }
                        $entityManager->flush();

                        $this->notifyStatusChange($profile);
                        $this->addFlash('success', 'Profile status updated successfully.');
                        return $this->redirectToRoute('admin_professional_profile_index');
                    }
                }

                if ($request->request->has('isVisible')) {
                    $newVisibility = $request->request->get('isVisible');
                    if (in_array($newVisibility, ['true', 'false'], true)) {
                        $isVisible = $newVisibility === 'true';
                        $profile->setIsVisible($isVisible);
                        $entityManager->flush();
                        $this->addFlash('success', 'Profile visibility updated successfully.');
                        return $this->redirectToRoute('admin_professional_profile_index');
                    }
                }
            }
        }

        return $this->render('admin/professional_profile/index.html.twig', [
            'profiles' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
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
        EntityManagerInterface $em
    ): Response {
        $originalStatus = $professionalProfile->getStatus();

        $form = $this->createForm(AdminProfessionalProfileFormType::class, $professionalProfile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($professionalProfile->getStatus() === false) {
                $professionalProfile->setIsVisible(false);
            }

            if ($originalStatus !== $professionalProfile->getStatus()) {
                $user = $professionalProfile->getUserProfile();
                $roles = $user->getRoles();

                if ($professionalProfile->getStatus() === true && !in_array('ROLE_PRO', $roles, true)) {
                    $roles[] = 'ROLE_PRO';
                    $user->setRoles($roles);
                }

                if ($professionalProfile->getStatus() === false && in_array('ROLE_PRO', $roles, true)) {
                    $roles = array_filter($roles, fn($r) => $r !== 'ROLE_PRO');
                    $user->setRoles(array_values($roles));
                }

                $this->notifyStatusChange($professionalProfile);
            }

            $em->flush();
            $this->addFlash('success', 'Professional profile updated successfully.');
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
        if (!$this->isCsrfTokenValid('delete' . $professionalProfile->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $em->remove($professionalProfile);
        $em->flush();
        $this->addFlash('success', 'Professional profile deleted successfully.');
        return $this->redirectToRoute('admin_professional_profile_index');
    }

    private function notifyStatusChange(ProfessionalProfile $profile): void
    {
        $user = $profile->getUserProfile();
        $statusText = match ($profile->getStatus()) {
            null => 'Pending',
            true => 'Approved',
            false => 'Rejected',
        };

        $this->sendEmailService->send(
            'no-reply@lusopictours.com',
            $user->getEmail(),
            'Change in your professional profile status',
            'professional_profile/professional_profile_status_change',
            [
                'user' => $user,
                'profile' => $profile,
                'status' => $statusText,
            ]
        );
    }
}
