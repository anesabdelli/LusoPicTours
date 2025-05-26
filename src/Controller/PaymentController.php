<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Payment;
use App\Entity\User;
use App\Form\PaymentSearchFilterFormType;
use App\Model\PaymentFilterData;
use App\Service\SendEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Stripe\Checkout\Session;
use Stripe\Stripe;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PaymentController extends AbstractController
{
    #[Route('/my-payments', name: 'client_payment_index')]
    #[IsGranted('ROLE_USER')]
    public function index(
        EntityManagerInterface $em,
        PaginatorInterface $paginator,
        Request $request
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // 1. Prepare filter data and form
        $filterData = new PaymentFilterData();
        $filterForm = $this->createForm(PaymentSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $filterForm->handleRequest($request);

        // 2. Get query builder from repository with filters applied
        $paymentRepository = $em->getRepository(Payment::class);
        $queryBuilder = $paymentRepository->findFilteredPaymentsForUser($user, $filterData);

        // 3. Paginate results
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            12, // items per page
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
                'template' => 'Pagination/pagination.html.twig',
            ]
        );

        // 4. Render template
        return $this->render('payment/index.html.twig', [
            'payments' => $pagination,
            'filterForm' => $filterForm->createView(),
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    #[Route('/booking/{id}/pay', name: 'app_payment_checkout')]
    public function checkout(Booking $booking, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        // Prevent duplicate payment
        $existingPayment = $em->getRepository(Payment::class)->findOneBy([
            'booking' => $booking,
            'status' => 'completed',
        ]);

        if ($existingPayment) {
            $this->addFlash('warning', 'Cette réservation a déjà été payée.');
            return $this->redirectToRoute('app_booking_show', ['id' => $booking->getId()]);
        }

        // Continue to Stripe session
        Stripe::setApiKey($_ENV['STRIPE_SK']);

        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $booking->getService()->getTitle(),
                    ],
                    'unit_amount' => intval($booking->getService()->getPrice() * 100),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $this->generateUrl('app_payment_success', ['id' => $booking->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            'cancel_url' => $this->generateUrl('app_payment_cancel', ['id' => $booking->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);

        return $this->redirect($session->url, 303);
    }


    #[Route('/booking/{id}/payment-success', name: 'app_payment_success')]
    public function success(
        Booking $booking,
        EntityManagerInterface $em,
        SendEmailService $sendEmailService
    ): Response {

        // safeguard to avoid paying more than one time
        $existingPayment = $em->getRepository(Payment::class)->findOneBy([
            'booking' => $booking,
            'status' => 'completed',
        ]);

        if ($existingPayment) {
            $this->addFlash('info', 'Le paiement a déjà été effectué pour cette réservation.');
            return $this->redirectToRoute('booking_show', ['id' => $booking->getId()]);
        }

        $payment = new Payment();
        $payment->setBooking($booking);
        $payment->setAmount($booking->getService()->getPrice());
        $payment->setDate(new \DateTime());
        $payment->setMethod('stripe');
        $payment->setStatus('completed');
        // ✅ Update booking status to "paid"
        $booking->setStatus('paid');

        $em->persist($payment);
        $em->flush();

        $user = $booking->getClient(); // assuming this method exists
        if ($user && $user->getEmail()) {
            $sendEmailService->send(
                'no-reply@lusopictours.com',
                $user->getEmail(),
                'Confirmation de paiement pour votre réservation',
                'payment/payment_confirmed',
                [
                    'booking' => $booking,
                    'payment' => $payment,
                ]
            );
        }

        return $this->render('payment/success.html.twig', ['booking' => $booking]);
    }

    #[Route('/booking/{id}/payment-cancel', name: 'app_payment_cancel')]
    public function cancel(Booking $booking): Response
    {
        $this->addFlash('warning', 'Le paiement a été annulé. Vous pouvez réessayer à tout moment.');

        return $this->redirectToRoute('app_booking_show', ['id' => $booking->getId()]);
    }

}
