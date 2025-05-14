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
}
