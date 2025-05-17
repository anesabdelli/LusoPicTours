<?php
// src/Form/Admin/PaymentFormType.php

namespace App\Form\admin;

use App\Entity\Booking;
use App\Entity\Payment;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminPaymentFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Payment Date',
                'disabled' => true, // disabled for editing
            ])
            ->add('amount', MoneyType::class, [
                'currency' => 'EUR',
                'label' => 'Amount',
                'disabled' => true, // disabled for editing
            ])
            ->add('method', ChoiceType::class, [
                'choices' => [
                    'Stripe' => 'stripe',
                    'PayPal' => 'paypal',
                    'Other' => 'other',
                ],
                'label' => 'Payment Method',
                'disabled' => false, // editable
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Completed' => 'completed',
                    'Pending' => 'pending',
                    'Failed' => 'failed',
                ],
                'label' => 'Status',
                'disabled' => false, // editable
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Payment::class,
        ]);
    }
}
