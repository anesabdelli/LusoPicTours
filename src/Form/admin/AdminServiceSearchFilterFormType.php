<?php
// src/Form/Admin/AdminServiceSearchFilterFormType.php

namespace App\Form\admin;

use App\Entity\User;
use App\Form\Pro\ProServiceSearchFilterFormType;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;

class AdminServiceSearchFilterFormType extends ProServiceSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Inherit from the Pro filter form
        parent::buildForm($builder, $options);

        // Add visibility status filter (admin-only)
        $builder->add('isVisible', ChoiceType::class, [
            'required' => false,
            'label' => 'Visibility',
            'placeholder' => 'All',
            'choices' => [
                'Visible' => true,
                'Hidden' => false,
            ],
        ]);
    }
}
