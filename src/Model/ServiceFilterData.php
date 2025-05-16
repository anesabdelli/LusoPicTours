<?php
namespace App\Model;

class ServiceFilterData
{
    public ?string $keywords = null;
    public ?string $location = null;
    public ?string $serviceType = null;
    public ?float $minPrice = null;
    public ?float $maxPrice = null;
    public ?string $sortBy = null;
    public ?float $minRating = null;

    // Pro-specific additions:
    public ?bool $isApproved = null;
    public ?int $minReviews = null;
    public ?int $minDuration = null;
    public ?int $maxDuration = null;
}
