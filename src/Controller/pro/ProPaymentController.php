<?php
// src/Controller/Pro/ProPaymentController.php

namespace App\Controller\pro;

use App\Entity\Payment;
use App\Entity\User;
use App\Repository\PaymentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Knp\Component\Pager\PaginatorInterface;

#[Route('/pro/payment')]
class ProPaymentController extends AbstractController
{
    #[Route('/', name: 'pro_payment_index', methods: ['GET'])]
    public function index(
        PaymentRepository $paymentRepository,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $query = $paymentRepository->findPaymentsForProfessional($user);

        $pagination = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );

        return $this->render('pro/payment/index.html.twig', [
            'payments' => $pagination,
        ]);
    }


    #[Route('/{id}', name: 'pro_payment_show', methods: ['GET'])]
    public function show(Payment $payment): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Security check: payment must belong to pro
        $serviceOwner = $payment->getBooking()?->getService()?->getProfessionalProfile()?->getUserProfile();
        $validMethods = ['stripe', 'paypal', 'other'];

        if ($serviceOwner !== $user || !in_array($payment->getMethod(), $validMethods, true)) {
            throw $this->createAccessDeniedException('You are not allowed to view this payment.');
        }

        return $this->render('pro/payment/show.html.twig', [
            'payment' => $payment,
        ]);
    }
}
