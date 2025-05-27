<?php

namespace App\Form\pro;

use App\Entity\Booking;
use App\Entity\Service;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for editing a booking from the professional's perspective.
 *
 * This form allows professionals to update booking details, including the booking date
 * and status, while keeping fields like the service, client, and client message read-only.
 */
class ProBookingFormType extends AbstractType
{
    /**
     * Builds the form for editing a booking.
     *
     * Adds fields for booking date, status, number of people, client message, service, and client.
     * Some fields are disabled to prevent modification by the professional.
     *
     * @param FormBuilderInterface $builder The form builder instance.
     * @param array<string, mixed> $options The form options, including 'service' and 'client'.
     *
     * @return void
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bookingDate', null, [
                'widget' => 'single_text',
                'disabled' => false,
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
                'label' => 'Booking Status',
            ])
            ->add('numberOfPeople', null, [
                'disabled' => true,
                'label' => 'Number of People',
            ])
            ->add('clientMessage', null, [
                'disabled' => true,
                'label' => 'Client Message',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'disabled' => true,
                'data' => $options['service'] ?? null,
                'label' => 'Service',
            ])
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'disabled' => true,
                'data' => $options['client'] ?? null,
                'label' => 'Client',
            ]);
    }

    /**
     * Configures the options for this form.
     *
     * Sets the default data class to Booking and requires 'service' and 'client' options.
     *
     * @param OptionsResolver $resolver The options resolver instance.
     *
     * @return void
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
        ]);

        $resolver->setRequired(['service', 'client']);
    }
}