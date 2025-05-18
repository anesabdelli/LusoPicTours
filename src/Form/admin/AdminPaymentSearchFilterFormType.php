<?php
namespace App\Form\admin;

use App\Model\PaymentFilterData;
use App\Entity\User;
use App\Entity\Service;
use App\Form\PaymentSearchFilterFormType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminPaymentSearchFilterFormType extends PaymentSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // First build base form fields
        parent::buildForm($builder, $options);

        // Add admin-specific fields
        $builder
            ->add('professionalEmail', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'required' => false,
                'placeholder' => 'All Professionals',
                'label' => 'Professional',
            ])
            ->add('clientId', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'required' => false,
                'placeholder' => 'All Clients',
                'label' => 'Client',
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
            ->add('serviceTitle', null, [
                'required' => false,
                'label' => 'Service Title',
                'attr' => ['placeholder' => 'Keyword...'],
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'required' => false,
                'placeholder' => 'All Services',
                'label' => 'Service',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentFilterData::class,
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
