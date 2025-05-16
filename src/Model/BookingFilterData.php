<?php
// src/Model/BookingFilterData.php
namespace App\Model;

use App\Entity\Service;
use App\Entity\User;

class BookingFilterData
{
    // generic
    public ?string $keywords    = null;
    public ?string $location    = null;

    // booking‑specific
    public ?string            $status      = null;
    public ?\DateTimeInterface $fromDate   = null;
    public ?\DateTimeInterface $toDate     = null;
    public ?string            $sortBy      = null;

    // pro‑specific
    public ?string $clientEmail = null;

    // Admin-specific
    public ?User $client = null;
    public ?User $professional = null;
    public ?Service $service = null;
}
