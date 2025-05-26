<?php

namespace App\Form\pro;

use App\Entity\Booking;
use App\Entity\Service;
use App\Entity\User;
use phpDocumentor\Reflection\PseudoTypes\False_;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProBookingFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bookingDate', null, [
                'widget' => 'single_text',
                'disabled' => false,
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
                'label' => 'Statut de la réservation',
            ])
            ->add('numberOfPeople', null, [
                'disabled' => true,
                'label' => 'Nombre de personnes',
            ])
            ->add('clientMessage', null, [
                'disabled' => true,
                'label' => 'Message du client',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'disabled' => true,
                'data' => $options['service'] ?? null,
                'label' => 'Service concerné',
            ])
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'disabled' => true,
                'data' => $options['client'] ?? null,
                'label' => 'Client',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
        ]);

        $resolver->setRequired(['service', 'client']);
    }
}
