<?php

namespace App\Model;

use App\Entity\Service;
use App\Entity\User;

/**
 * Model for filtering Payment results.
 */
class PaymentFilterData
{
    /**
     * Search keywords (typically applied to service title).
     */
    public ?string $keywords = null;

    public ?string $location = null;

    /**
     * Optional: Alias for keywords, used in repository.
     */
    public ?string $serviceTitle = null;

    /**
     * Minimum payment amount filter.
     */
    public ?float $minAmount = null;

    /**
     * Maximum payment amount filter.
     */
    public ?float $maxAmount = null;

    /**
     * Payment method (e.g. 'stripe', 'PayPal', 'other').
     */
    public ?string $paymentMethod = null;

    /**
     * Payment status (e.g. 'completed', 'pending', 'failed', etc.).
     */
    public ?string $status = null;

    /**
     * Start date for payment filter.
     */
    public ?\DateTimeInterface $startDate = null;

    /**
     * End date for payment filter.
     */
    public ?\DateTimeInterface $endDate = null;

    /**
     * Sorting option:
     * - 'date_desc' (default)
     * - 'date_asc'
     * - 'amount_desc'
     * - 'amount_asc'
     */
    public ?string $sortBy = null;

    public ?User $client = null;

    public ?Service $service = null;

    // Admin-specific filters
    public ?User $professionalEmail = null; // filter payments by professional (pro)
    public ?int $clientId = null;       // filter payments by client

    // Add getters/setters or public properties depending on your style

}
