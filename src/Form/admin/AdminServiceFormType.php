<?php

namespace App\Form\admin;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for editing service details in the admin interface.
 *
 * Allows administrators to modify service details such as title, description, price, and approval status.
 */
class AdminServiceFormType extends AbstractType
{
    /**
     * Builds the service form with specified fields and options.
     *
     * @param FormBuilderInterface $builder The form builder.
     * @param array $options The options for the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
                'label' => 'Description',
            ])
            ->add('serviceType', TextType::class, [
                'required' => false,
                'label' => 'Service Type',
            ])
            ->add('price', NumberType::class, [
                'required' => false,
                'label' => 'Price',
            ])
            ->add('duration', NumberType::class, [
                'required' => false,
                'label' => 'Duration',
            ])
            ->add('location', TextType::class, [
                'required' => false,
                'label' => 'Location',
            ])
            ->add('isApproved', ChoiceType::class, [
                'choices' => [
                    'Pending' => null,
                    'Approved' => true,
                    'Rejected' => false,
                ],
                'required' => false,
                'label' => 'Approval Status',
            ])
            ->add('isVisible', CheckboxType::class, [
                'required' => false,
                'label' => 'Is Visible',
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
            'data_class' => Service::class,
        ]);
    }
}