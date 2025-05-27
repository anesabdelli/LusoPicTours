<?php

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

/**
 * Form type for editing payment details in the admin interface.
 *
 * Allows administrators to modify payment method and status, with date and amount disabled.
 */
class AdminPaymentFormType extends AbstractType
{
    /**
     * Builds the payment form with specified fields and options.
     *
     * @param FormBuilderInterface $builder The form builder.
     * @param array $options The options for the form.
     */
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
            ]);
    }

    /**
     * Configures the options for this form.
     *
     * @param OptionsResolver $resolver The resolver for the form options.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Payment::class,
        ]);
    }
}