<?php
// src/Form/Filter/ProServiceFilterFormType.php

namespace App\Form\pro;

use App\Form\ServiceSearchFilterFormType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProServiceSearchFilterFormType extends ServiceSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Call parent to reuse User filter fields
        parent::buildForm($builder, $options);

        // Add approval status filter
        $builder->add('isApproved', ChoiceType::class, [
            'required' => false,
            'label' => 'Approval Status',
            'choices' => [
                'Approved' => true,
                'Pending' => null,
                'Rejected' => false,
            ],
            'placeholder' => 'All',
        ]);

        // Add duration min/max (optional)
        $builder->add('minDuration', NumberType::class, [
            'required' => false,
            'label' => 'Min Duration (min)',
        ]);
        $builder->add('maxDuration', NumberType::class, [
            'required' => false,
            'label' => 'Max Duration (min)',
        ]);
    }

}
