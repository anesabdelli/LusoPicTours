<?php
namespace App\Model;

use App\Entity\User;

class ServiceFilterData
{
    // generic
    public ?string $keywords = null;
    public ?string $location = null;


    public ?string $serviceType = null;
    public ?float $minPrice = null;
    public ?float $maxPrice = null;
    public ?string $sortBy = null;
    public ?float $minRating = null;

    // Pro-Admin-specific additions:
    public ?bool $isApproved = null;
    public ?int $minDuration = null;
    public ?int $maxDuration = null;

    // Admin-specific additions:
    public ?bool $isVisible = null;

}
