<?php
// src/Form/pro/ProPaymentSearchFilterFormType.php

namespace App\Form\pro;

use App\Entity\Service;
use App\Entity\User;
use App\Form\PaymentSearchFilterFormType;
use App\Repository\ServiceRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProPaymentSearchFilterFormType extends PaymentSearchFilterFormType
{
    private ServiceRepository $serviceRepository;

    public function __construct(ServiceRepository $serviceRepository)
    {
        $this->serviceRepository = $serviceRepository;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        // Add Client filter
        $builder->add('client', EntityType::class, [
            'class' => User::class,
            'choice_label' => 'fullName', // or email
            'required' => false,
            'label' => 'Client',
            'placeholder' => 'All Clients',
        ]);

        // Fetch services from repository instead of hardcoding query_builder
        $services = [];
        if (isset($options['pro']) && $options['pro'] instanceof User) {
            $services = $this->serviceRepository->findServicesByProfessional($options['pro']);
        }

        $builder
            ->add('service', EntityType::class, [
            'class' => Service::class,
            'choice_label' => 'title',
            'required' => false,
            'label' => 'Service',
            'placeholder' => 'All Services',
            'choices' => $services,
            ])
            ->add('startDate', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'label' => 'Start Date',
            ])
            ->add('endDate', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'label' => 'End Date',
            ])
            ->add('serviceTitle', TextType::class, [
                'required' => false,
                'label' => 'Service Title',
            ]);
        ;

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setRequired('pro');
    }
}
