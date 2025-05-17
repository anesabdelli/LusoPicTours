<?php
// src/Controller/Admin/AdminPaymentController.php

namespace App\Controller\admin;

use App\Entity\Payment;
use App\Form\admin\AdminPaymentFormType;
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
        PaymentRepository $paymentRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        // Use query builder or DQL for pagination, better than findAll()
        $queryBuilder = $paymentRepository->createQueryBuilder('p')
            ->orderBy('p.date', 'DESC');

        $pagination = $paginator->paginate(
            $queryBuilder, // query, not result
            $request->query->getInt('page', 1), // current page, default 1
            10 // limit per page, adjust as needed
        );

        return $this->render('admin/payment/index.html.twig', [
            'payments' => $pagination, // pass pagination to twig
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
