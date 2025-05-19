<?php

// src/Form/Admin/Filter/AdminProfessionalProfileSearchFilterFormType.php
namespace App\Form\admin;

use App\Model\ProfessionalProfileFilterData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Form\AbstractSearchFilterFormType;

class AdminProfessionalProfileSearchFilterFormType extends AbstractSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder
            ->add('isApproved', ChoiceType::class, [
                'label' => 'Approval Status',
                'required' => false,
                'placeholder' => 'All',
                'choices' => [
                    'Approved' => true,
                    'Not Approved' => false,
                ],
            ])
            ->add('isVisible', ChoiceType::class, [
                'label' => 'Visibility',
                'required' => false,
                'placeholder' => 'All',
                'choices' => [
                    'Visible' => true,
                    'Hidden' => false,
                ],
            ])
            ->add('sortBy', ChoiceType::class, [
                'label' => false,
                'required' => false,
                'placeholder' => 'Sort By',
                'choices' => [
                    'Newest First' => 'newest',
                    'Oldest First' => 'oldest',
                    'Email A-Z' => 'name_asc',
                    'Email Z-A' => 'name_desc',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProfessionalProfileFilterData::class,
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
