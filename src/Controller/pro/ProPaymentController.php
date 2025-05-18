<?php
// src/Controller/Pro/ProPaymentController.php

namespace App\Controller\pro;

use App\Entity\Payment;
use App\Entity\User;
use App\Form\pro\ProPaymentSearchFilterFormType;
use App\Model\PaymentFilterData;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/pro/payment')]
class ProPaymentController extends AbstractController
{
    #[Route('/', name: 'pro_payment_index', methods: ['GET'])]
    // TODO #[IsGranted('ROLE_PRO')]
    public function index(
        Request $request,
        PaginatorInterface $paginator,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // 1. Prepare filter data and form
        $filterData = new PaymentFilterData();
        $filterForm = $this->createForm(ProPaymentSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
            'pro' => $user,
        ]);
        $filterForm->handleRequest($request);

        // 2. Get query builder with filters
        $paymentRepository = $em->getRepository(Payment::class);
        $queryBuilder = $paymentRepository->findFilteredPaymentsForProfessional($user, $filterData);

        // 3. Paginate results
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // 4. Render template
        return $this->render('pro/payment/index.html.twig', [
            'payments' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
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
