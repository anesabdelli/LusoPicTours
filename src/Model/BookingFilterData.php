<?php
namespace App\Model;

class BookingFilterData
{
    // generic
    public ?string $keywords = null;
    public ?string $location = null;

    // booking‑specific
    public ?string $status     = null;
    public ?\DateTimeInterface $fromDate = null;
    public ?\DateTimeInterface $toDate   = null;
    public ?string $sortBy     = null;
}
