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

class AdminBookingFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bookingDate', DateTimeType::class, [
                'widget' => 'single_text',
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
            ])
            ->add('numberOfPeople')
            ->add('clientMessage', TextareaType::class, [
                'disabled' => true, // <-- read-only for admin
                'required' => false,
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'title',
                'disabled' => true, // optional: depends on your logic
            ])
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'fullIdentifier',
                'disabled' => true,
            ])
        ;
    }
}
