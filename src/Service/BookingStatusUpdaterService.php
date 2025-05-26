<?php

namespace App\Service;

use App\Entity\Booking;
use App\Service\SendEmailService;

class BookingStatusUpdaterService
{
    public function __construct(private SendEmailService $sendEmailService)
    {
    }

    public function notifyStatusChange(Booking $booking): void
    {
        $status = $booking->getStatus();
        $templatePath = sprintf('booking/%s', $status);

        $this->sendEmailService->send(
            'no-reply@lusopictours.com',
            $booking->getClient()->getEmail(),
            'Mise à jour de votre réservation',
            $templatePath,
            ['booking' => $booking]
        );
    }
}
