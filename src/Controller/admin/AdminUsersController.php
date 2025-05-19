<?php
// src/Controller/admin/AdminUsersController.php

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
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/users')]
class AdminUsersController extends AbstractController
{
    #[Route('/', name: 'admin_user_profile_index', methods: ['GET'])]
    public function index(
        Request $request,
        PaginatorInterface $paginator,
        UserRepository $userRepository
    ): Response {
        $filterData = new UsersFilterData();
        $filterForm = $this->createForm(AdminUserSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        $queryBuilder = $userRepository->findAll();

        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        return $this->render('admin/user_profile/index.html.twig', [
            'users' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_user_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AdminUsersFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Profil utilisateur mis à jour avec succès.');
            return $this->redirectToRoute('admin_user_profile_index');
        }

        return $this->render('admin/user_profile/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_user_profile_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user_profile/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}', name: 'admin_user_profile_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            $em->remove($user);
            $em->flush();
        }

        return $this->redirectToRoute('admin_user_profile_index');
    }

}
