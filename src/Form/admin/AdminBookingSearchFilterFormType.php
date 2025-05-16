<?php
// src/Form/admin/AdminBookingSearchFilterFormType.php

namespace App\Form\admin;

use App\Entity\Service;
use App\Entity\User;
use App\Form\BookingSearchFilterFormType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\FormBuilderInterface;

class AdminBookingSearchFilterFormType extends BookingSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Inherit base booking filters (keywords, location, status, dates, sortBy)
        parent::buildForm($builder, $options);

        // Admin-specific filters
        $builder
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'fullIdentifier',
                'required' => false,
                'label' => 'Client',
                'placeholder' => 'Tous les clients',
            ])
            ->add('professional', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'fullIdentifier',
                'required' => false,
                'label' => 'Prestataire',
                'placeholder' => 'Tous les prestataires',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'required' => false,
                'label' => 'Service',
                'placeholder' => 'Tous les services',
            ]);
    }
}
