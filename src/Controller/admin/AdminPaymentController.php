<?php

namespace App\Controller\admin;

use App\Entity\Payment;
use App\Form\admin\AdminPaymentFormType;
use App\Form\admin\AdminPaymentSearchFilterFormType;
use App\Model\PaymentFilterData;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing payment-related actions for administrators.
 *
 * Handles listing, viewing, editing, and deleting payments, with inline status editing.
 * Access is restricted to users with the ROLE_ADMIN role.
 *
 * @Route("/admin/payment")
 */
#[Route('/admin/payment')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPaymentController extends AbstractController
{
    /**
     * Displays a paginated list of payments with filtering and inline status editing.
     *
     * @param Request $request The HTTP request object.
     * @param PaymentRepository $paymentRepository Repository for payment entities.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of payments and filter form.
     */
    #[Route('/', name: 'admin_payment_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PaymentRepository $paymentRepository,
        PaginatorInterface $paginator,
        EntityManagerInterface $entityManager
    ): Response {
        $filterData = new PaymentFilterData();
        $filterForm = $this->createForm(AdminPaymentSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        $queryBuilder = $paymentRepository->findFilteredPaymentsForAdmin($filterData);

        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // Handle inline status change via POST
        if ($request->isMethod('POST') && $request->request->has('payment_id') && $request->request->has('status')) {
            $paymentId = $request->request->get('payment_id');
            $newStatus = $request->request->get('status');
            $payment = $paymentRepository->find($paymentId);

            if ($payment && in_array($newStatus, ['completed', 'pending', 'failed'], true)) {
                $payment->setStatus($newStatus);
                $entityManager->flush();

                $this->addFlash('success', 'Payment status updated successfully.');
                return $this->redirectToRoute('admin_payment_index');
            }
        }

        return $this->render('admin/payment/index.html.twig', [
            'payments' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Displays the details of a specific payment.
     *
     * @param Payment $payment The payment entity to display.
     *
     * @return Response The rendered view with payment details.
     */
    #[Route('/{id}', name: 'admin_payment_show', methods: ['GET'])]
    public function show(Payment $payment): Response
    {
        return $this->render('admin/payment/show.html.twig', [
            'payment' => $payment,
        ]);
    }

    /**
     * Edits a specific payment.
     *
     * @param Request $request The HTTP request object.
     * @param Payment $payment The payment entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the edit form or a redirect on success.
     */
    #[Route('/{id}/edit', name: 'admin_payment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Payment $payment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AdminPaymentFormType::class, $payment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Payment updated successfully.');
            return $this->redirectToRoute('admin_payment_index');
        }

        return $this->render('admin/payment/edit.html.twig', [
            'payment' => $payment,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Deletes a specific payment.
     *
     * @param Request $request The HTTP request object for CSRF validation.
     * @param Payment $payment The payment entity to delete.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response A redirect to the index page after deletion.
     */
    #[Route('/{id}/delete', name: 'admin_payment_delete', methods: ['POST'])]
    public function delete(Request $request, Payment $payment, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $payment->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($payment);
        $entityManager->flush();
        $this->addFlash('success', 'Payment deleted successfully.');
        return $this->redirectToRoute('admin_payment_index');
    }
}