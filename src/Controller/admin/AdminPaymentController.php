<?php
// src/Controller/Admin/AdminPaymentController.php

namespace App\Controller\admin;

use App\Entity\Payment;
use App\Form\admin\AdminPaymentFormType;
use App\Form\admin\AdminPaymentSearchFilterFormType;
use App\Model\PaymentFilterData;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface; // <-- import paginator
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/payment')]
class AdminPaymentController extends AbstractController
{
    #[Route('/', name: 'admin_payment_index', methods: ['GET'])]
    public function index(
        Request $request,
        PaginatorInterface $paginator,
        EntityManagerInterface $em
    ): Response {
        // 1. Prepare filter data and form
        $filterData = new PaymentFilterData();
        $filterForm = $this->createForm(AdminPaymentSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        // 2. Get repository and query builder with filters
        $paymentRepository = $em->getRepository(Payment::class);
        $queryBuilder = $paymentRepository->findFilteredPaymentsForAdmin($filterData);

        // 3. Paginate results
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            12,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // 4. Render template with pagination and filter form
        return $this->render('admin/payment/index.html.twig', [
            'payments' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/{id}', name: 'admin_payment_show', methods: ['GET'])]
    public function show(Payment $payment): Response
    {
        return $this->render('admin/payment/show.html.twig', [
            'payment' => $payment,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_payment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Payment $payment, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AdminPaymentFormType::class, $payment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Payment updated successfully.');

            return $this->redirectToRoute('admin_payment_index');
        }

        return $this->render('admin/payment/edit.html.twig', [
            'payment' => $payment,
            'form' => $form->createView(),
        ]);
    }
    #[Route('/{id}/delete', name: 'admin_payment_delete', methods: ['POST'])]
    public function delete(Request $request, Payment $payment, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $payment->getId(), $request->request->get('_token'))) {
            $em->remove($payment);
            $em->flush();

            $this->addFlash('success', 'Payment deleted successfully.');
        }

        return $this->redirectToRoute('admin_payment_index');
    }
}
