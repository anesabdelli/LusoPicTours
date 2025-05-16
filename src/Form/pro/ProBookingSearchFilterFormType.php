<?php
// src/Form/Filter/ProBookingSearchFilterFormType.php

namespace App\Form\pro;

use App\Form\BookingSearchFilterFormType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;

class ProBookingSearchFilterFormType extends BookingSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Reuse all user filters (keywords, location, status, fromDate, toDate, sortBy)
        parent::buildForm($builder, $options);

        // Add professional‑specific filter: client email
        $builder->add('clientEmail', SearchType::class, [
            'required' => false,
            'label'    => 'Client Email',
            'attr'     => ['placeholder' => 'Search by client email'],
        ]);
    }
}
