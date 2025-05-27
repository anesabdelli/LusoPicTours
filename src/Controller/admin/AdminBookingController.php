<?php

namespace App\Controller\admin;

use App\Entity\Booking;
use App\Entity\User;
use App\Form\admin\AdminBookingFormType;
use App\Form\admin\AdminBookingSearchFilterFormType;
use App\Model\BookingFilterData;
use App\Repository\BookingRepository;
use App\Service\BookingStatusUpdaterService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for managing booking-related actions for administrators.
 *
 * This controller handles the listing, viewing, editing, and status updates of bookings,
 * with access restricted to users with the ROLE_ADMIN role.
 *
 */
#[Route('/admin/booking')]
#[IsGranted('ROLE_ADMIN')]
final class AdminBookingController extends AbstractController
{
    /**
     * Displays a paginated list of bookings with filtering options.
     *
     * Allows admins to view and filter bookings based on various criteria, with inline status editing.
     *
     * @param Request $request The HTTP request object.
     * @param BookingRepository $bookingRepository Repository for booking entities.
     * @param PaginatorInterface $paginator Service for paginating query results.
     * @param Security $security Service to retrieve the authenticated user.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     *
     * @return Response The rendered view with the list of bookings and filter form.
     */
    #[Route(name: 'app_admin_booking_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        PaginatorInterface $paginator,
        Security $security,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User $admin The authenticated admin user */
        $admin = $security->getUser();

        $filterData = new BookingFilterData();
        $form = $this->createForm(AdminBookingSearchFilterFormType::class, $filterData, [
            'method' => 'GET',
        ]);
        $form->handleRequest($request);

        $qb = $bookingRepository->findByAdminFilters($filterData);

        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            10,
            [
                'wrap-queries' => true,
                'useOutputWalkers' => true,
            ]
        );

        // Handle inline status change via POST
        if ($request->isMethod('POST') && $request->request->has('booking_id') && $request->request->has('status')) {
            $bookingId = $request->request->get('booking_id');
            $newStatus = $request->request->get('status');
            $booking = $bookingRepository->find($bookingId);

            if ($booking && in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed', 'refunded', 'paid'], true)) {
                $booking->setStatus($newStatus);
                $entityManager->flush();

                $this->addFlash('success', 'Booking status updated successfully.');
                return $this->redirectToRoute('app_admin_booking_index');
            }
        }

        return $this->render('admin/booking/index.html.twig', [
            'bookings' => $pagination,
            'filterForm' => $form,
            'admin' => $admin,
            'showFilters' => $request->query->getBoolean('toggle_filters', false),
        ]);
    }

    /**
     * Displays the details of a specific booking.
     *
     * Renders the booking details page for admin review.
     *
     * @param Booking $booking The booking entity to display.
     *
     * @return Response The rendered view with booking details.
     */
    #[Route('/{id}', name: 'app_admin_booking_show', methods: ['GET'])]
    public function show(Booking $booking): Response
    {
        return $this->render('admin/booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    /**
     * Edits a specific booking.
     *
     * Allows admins to modify booking details and status, with notification on status changes.
     *
     * @param Request $request The HTTP request object.
     * @param Booking $booking The booking entity to edit.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param BookingStatusUpdaterService $bookingStatusUpdater Service to notify status changes.
     *
     * @return Response The rendered view with the edit form or a redirect on success.
     */
    #[Route('/{id}/edit', name: 'app_admin_booking_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        $originalStatus = $booking->getStatus();

        $form = $this->createForm(AdminBookingFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $newStatus = $booking->getStatus();
            if ($newStatus !== $originalStatus) {
                $bookingStatusUpdater->notifyStatusChange($booking);
            }

            $this->addFlash('success', 'Booking updated successfully.');
            return $this->redirectToRoute('app_admin_booking_index');
        }

        return $this->render('admin/booking/edit.html.twig', [
            'booking' => $booking,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Changes the status of a booking via a dedicated route.
     *
     * Handles status updates with CSRF validation and notifications.
     *
     * @param Request $request The HTTP request object.
     * @param Booking $booking The booking entity to update.
     * @param EntityManagerInterface $entityManager Doctrine entity manager for database operations.
     * @param BookingStatusUpdaterService $bookingStatusUpdater Service to notify status changes.
     *
     * @return Response A redirect to the index page after status update.
     *
     * @throws AccessDeniedHttpException If the CSRF token is invalid.
     */
    #[Route('/{id}/change-status', name: 'app_admin_booking_change_status', methods: ['POST'])]
    public function changeStatus(
        Request $request,
        Booking $booking,
        EntityManagerInterface $entityManager,
        BookingStatusUpdaterService $bookingStatusUpdater
    ): Response {
        if (!$this->isCsrfTokenValid('change_status' . $booking->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $newStatus = $request->request->get('status');

        if (in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed', 'refunded', 'paid'], true)) {
            $booking->setStatus($newStatus);
            $entityManager->flush();

            $bookingStatusUpdater->notifyStatusChange($booking);
            $this->addFlash('success', 'Booking status updated successfully.');
        } else {
            $this->addFlash('error', 'Invalid status.');
        }

        return $this->redirectToRoute('app_admin_booking_index');
    }

    /**
     * Redirects to the edit page for booking validation.
     *
     * Provides a shortcut to edit a booking for validation purposes.
     *
     * @param Booking $booking The booking entity to validate.
     *
     * @return Response A redirect to the edit page.
     */
    #[Route('/{id}/validate', name: 'app_admin_booking_validate', methods: ['GET'])]
    public function validate(Booking $booking): Response
    {
        return $this->redirectToRoute('app_admin_booking_edit', ['id' => $booking->getId()]);
    }
}