<?php

namespace App\Form\admin;

use App\Entity\ProfessionalProfile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for editing professional profile details in the admin interface.
 *
 * Allows administrators to modify bio, type, location, portfolio URL, visibility, and status.
 */
class AdminProfessionalProfileFormType extends AbstractType
{
    /**
     * Builds the professional profile form with specified fields and options.
     *
     * @param FormBuilderInterface $builder The form builder.
     * @param array $options The options for the form.
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bio', TextareaType::class, [
                'required' => false,
                'label' => 'Bio',
            ])
            ->add('professionalType', TextType::class, [
                'required' => false,
                'label' => 'Professional Type',
            ])
            ->add('activityLocation', TextType::class, [
                'required' => false,
                'label' => 'Activity Location',
            ])
            ->add('portfolioUrl', TextType::class, [
                'required' => false,
                'label' => 'Portfolio URL',
            ])
            ->add('isVisible', CheckboxType::class, [
                'required' => false,
                'label' => 'Is Visible',
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Approved' => true,
                    'Rejected' => false,
                ],
                'label' => 'Status',
                'placeholder' => 'Pending',
                'required' => false,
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
            'data_class' => ProfessionalProfile::class,
        ]);
    }
}