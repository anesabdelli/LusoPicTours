<?php

namespace App\Controller\pro;

use App\Entity\Payment;
use App\Entity\User;
use App\Form\pro\ProPaymentSearchFilterFormType;
use App\Model\PaymentFilterData;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing payment-related actions for professionals.
 *
 * This controller handles the listing and detailed viewing of payments associated with a professional's services,
 * with access restricted to users with the ROLE_PRO role.
 *
 */
#[Route('/pro/payment')]
#[IsGranted('ROLE_PRO')]
final class ProPaymentController extends AbstractController
{
    /**
     * Displays a paginated list of payments for the authenticated professional.
     *
     * This action allows the professional to view and filter their payments based on various criteria.
     * It supports pagination and dynamic filtering through a form.
     *
     * @param Request $request The HTTP request object.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param EntityManagerInterface $em Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of payments and filter form.
     */
    #[Route('/', name: 'pro_payment_index', methods: ['GET'])]
    public function index(
        Request $request,
        PaginatorInterface $paginator,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user The authenticated professional user */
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
            12,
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

    /**
     * Displays the details of a specific payment.
     *
     * This action renders the details of a payment, ensuring that only the associated professional can view it.
     * It validates the payment method and checks ownership before rendering.
     *
     * @param Payment $payment The payment entity to display.
     *
     * @return Response The rendered view with payment details.
     *
     * @throws AccessDeniedHttpException If the authenticated user is not the payment's professional or the payment method is invalid.
     */
    #[Route('/{id}', name: 'pro_payment_show', methods: ['GET'])]
    public function show(Payment $payment): Response
    {
        /** @var User $user The authenticated professional user */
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