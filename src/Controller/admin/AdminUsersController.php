<?php

namespace App\Controller\admin;

use App\Entity\User;
use App\Form\admin\AdminUsersFormType;
use App\Form\admin\AdminUserSearchFilterFormType;
use App\Model\UsersFilterData;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing user-related actions for administrators.
 *
 * Handles listing, viewing, editing, and deleting users, with inline role and verification status editing.
 * Access is restricted to users with the ROLE_ADMIN role.
 *
 */
#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class AdminUsersController extends AbstractController
{
    /**
     * Displays a paginated list of users with filtering and inline role/verification editing.
     *
     * Allows admins to filter users by email, verification status, and roles. Also handles inline updates
     * for verification status and roles via POST requests, with CSRF protection.
     *
     * @param Request $request The HTTP request object containing filter and pagination data.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param UserRepository $userRepository Repository for user entities.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of users and filter form.
     */
    #[Route('/', name: 'admin_user_profile_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PaginatorInterface $paginator,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Initialize filter data and form
        $filterData = new UsersFilterData();
        $filterForm = $this->createForm(AdminUserSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        // Build query with filters
        $queryBuilder = $userRepository->createQueryBuilder('u');

        if (!empty($filterData->email)) {
            $queryBuilder->andWhere('u.email LIKE :email')
                ->setParameter('email', '%' . $filterData->email . '%');
        }

        if (!empty($filterData->isVerified)) {
            $queryBuilder->andWhere('u.isVerified = :isVerified')
                ->setParameter('isVerified', $filterData->isVerified);
        }

        if (!empty($filterData->roles)) {
            // Ensure exact match for roles to avoid partial matches
            $queryBuilder->andWhere('u.roles LIKE :role')
                ->setParameter('role', '%"' . $filterData->roles . '"%');
        }

        // Paginate the results
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // Handle inline editing for isVerified and roles
        if ($request->isMethod('POST') && $request->request->has('user_id')) {
            $userId = $request->request->get('user_id');
            $user = $userRepository->find($userId);

            if (!$user) {
                $this->addFlash('error', 'User not found.');
                return $this->redirectToRoute('admin_user_profile_index');
            }

            if ($request->request->has('isVerified')) {
                if (!$this->isCsrfTokenValid('change_verified' . $userId, $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Invalid CSRF token for verification update.');
                }

                $isVerified = $request->request->get('isVerified') === 'true';
                $user->setIsVerified($isVerified);
                $entityManager->flush();
                $this->addFlash('success', 'User verification status updated successfully.');
                return $this->redirectToRoute('admin_user_profile_index');
            }

            if ($request->request->has('roles')) {
                if (!$this->isCsrfTokenValid('change_roles' . $userId, $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Invalid CSRF token for roles update.');
                }

                $newRoles = (array) $request->request->get('roles');
                // Validate roles against allowed values
                $allowedRoles = ['ROLE_ADMIN', 'ROLE_PRO'];
                $newRoles = array_filter($newRoles, fn($role) => in_array($role, $allowedRoles, true));

                // Always include ROLE_USER as a default role
                if (!in_array('ROLE_USER', $newRoles, true)) {
                    $newRoles[] = 'ROLE_USER';
                }

                $user->setRoles($newRoles);
                $entityManager->flush();
                $this->addFlash('success', 'User roles updated successfully.');
                return $this->redirectToRoute('admin_user_profile_index');
            }
        }

        return $this->render('admin/user_profile/index.html.twig', [
            'users' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Edits a specific user.
     *
     * Allows admins to modify user details through a form, including email, name, language, verification status, and roles.
     *
     * @param Request $request The HTTP request object containing form data.
     * @param User $user The user entity to edit.
     * @param EntityManagerInterface $em Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the edit form or a redirect on success.
     */
    #[Route('/{id}/edit', name: 'admin_user_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AdminUsersFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'User profile updated successfully.');
            return $this->redirectToRoute('admin_user_profile_index');
        }

        return $this->render('admin/user_profile/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Displays the details of a specific user.
     *
     * Shows user details such as email, name, verification status, roles, registration date, language, and profile picture.
     *
     * @param User $user The user entity to display.
     *
     * @return Response The rendered view with user details.
     */
    #[Route('/{id}', name: 'admin_user_profile_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user_profile/show.html.twig', [
            'user' => $user,
        ]);
    }

    /**
     * Deletes a specific user.
     *
     * Removes a user from the database after validating the CSRF token to prevent unauthorized deletion.
     *
     * @param Request $request The HTTP request object for CSRF validation.
     * @param User $user The user entity to delete.
     * @param EntityManagerInterface $em Doctrine entity manager for database operations.
     *
     * @return Response A redirect to the index page after deletion.
     *
     * @throws \Symfony\Component\AccessDeniedException If the CSRF token is invalid.
     */
    #[Route('/{id}/delete', name: 'admin_user_profile_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $em->remove($user);
        $em->flush();
        $this->addFlash('success', 'User deleted successfully.');
        return $this->redirectToRoute('admin_user_profile_index');
    }
}