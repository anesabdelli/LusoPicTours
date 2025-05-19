<?php

// src/Model/Filter/ProfessionalProfileFilterData.php
namespace App\Model;

class ProfessionalProfileFilterData
{
    public ?string $keywords = null;

    public ?string $location = null;

    public ?bool $isApproved = null;

    public ?bool $isVisible = null;

    public ?string $sortBy = null;
}
