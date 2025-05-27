<?php

namespace App\Form\pro;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for creating and editing a service from the professional's perspective.
 *
 * This form includes fields for service title, description, type, price, duration, availability, and location,
 * with some fields marked as optional.
 */
class ProServiceFormType extends AbstractType
{
    /**
     * Builds the form for creating or editing a service.
     *
     * Adds fields for title, description, service type, price, duration, availability, and location.
     *
     * @param FormBuilderInterface $builder The form builder instance.
     * @param array<string, mixed> $options The form options.
     *
     * @return void
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
            ])
            ->add('serviceType', TextType::class, [
                'label' => 'Service Type',
            ])
            ->add('price', NumberType::class, [
                'label' => 'Price',
                'scale' => 2,
                'attr' => ['min' => 0],
            ])
            ->add('duration', NumberType::class, [
                'label' => 'Duration (minutes)',
                'attr' => ['min' => 0],
            ])
            ->add('availability', TextareaType::class, [
                'label' => 'Availability',
                'required' => false,
            ])
            ->add('location', TextType::class, [
                'label' => 'Location',
                'required' => false,
            ]);
    }

    /**
     * Configures the options for this form.
     *
     * Sets the default data class to Service.
     *
     * @param OptionsResolver $resolver The options resolver instance.
     *
     * @return void
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
        ]);
    }
}