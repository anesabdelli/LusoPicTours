<?php

namespace App\Form\admin;

use App\Entity\Booking;
use App\Entity\Service;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for editing booking details in the admin interface.
 *
 * This form allows administrators to modify booking date, status, and number of people,
 * while keeping client message, service, and client fields read-only.
 */
class AdminBookingFormType extends AbstractType
{
    /**
     * Builds the booking form with specified fields and options.
     *
     * @param FormBuilderInterface $builder The form builder.
     * @param array $options The options for the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bookingDate', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Booking Date',
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Pending' => 'pending',
                    'Confirmed' => 'confirmed',
                    'Cancelled' => 'cancelled',
                    'Completed' => 'completed',
                    'Refunded' => 'refunded',
                    'Paid' => 'paid',
                ],
                'label' => 'Status',
            ])
            ->add('numberOfPeople', null, [
                'label' => 'Number of People',
            ])
            ->add('clientMessage', TextareaType::class, [
                'disabled' => true, // Read-only for admin
                'required' => false,
                'label' => 'Client Message',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'disabled' => true,
                'label' => 'Service',
            ])
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'fullIdentifier',
                'disabled' => true,
                'label' => 'Client',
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
            'data_class' => Booking::class,
        ]);
    }
}