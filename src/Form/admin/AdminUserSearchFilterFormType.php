<?php
// src/Form/admin/AdminUserSearchFilterFormType.php

namespace App\Form\admin;

use App\Model\UsersFilterData;
use App\Form\AbstractSearchFilterFormType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminUserSearchFilterFormType extends AbstractSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options); // adds 'keywords' and 'location'

        $builder
            ->add('email', TextType::class, [
                'required' => false,
                'label' => false,
                'attr' => [
                    'placeholder' => 'Email',
                    'class' => 'email-input',
                ],
            ])
            ->add('name', TextType::class, [
                'required' => false,
                'label' => false,
                'attr' => [
                    'placeholder' => 'Name',
                    'class' => 'name-input',
                ],
            ])
            ->add('isVerified', ChoiceType::class, [
                'required' => false,
                'placeholder' => 'Email Verified',
                'choices' => [
                    'Verified' => true,
                    'Not Verified' => false,
                ],
            ])
            // TODO :  uncomment after fixin UserRepository
//            ->add('role', ChoiceType::class, [
//                'required' => false,
//                'choices' => [
//                    'Client' => 'ROLE_CLIENT',
//                    'Professional' => 'ROLE_PRO',
//                    'Admin' => 'ROLE_ADMIN',
//                ],
//            ])
            ->add('sortBy', ChoiceType::class, [
                'required' => false,
                'placeholder' => 'Sort By',
                'choices' => [
                    'Name A-Z' => 'name_asc',  // you had 'email_asc' twice here by mistake
                    'Name Z-A' => 'name_desc',
                    'Email A-Z' => 'email_asc',
                    'Email Z-A' => 'email_desc',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UsersFilterData::class,
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}

