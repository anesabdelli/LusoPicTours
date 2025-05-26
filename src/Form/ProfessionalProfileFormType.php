<?php

namespace App\Form;

use App\Entity\ProfessionalProfile;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form type for creating and editing professional profiles.
 *
 * This form handles the input fields for a user's professional profile, including bio, location,
 * covered area, portfolio URL, and professional type.
 */
class ProfessionalProfileFormType extends AbstractType
{
    /**
     * Builds the form fields for the professional profile.
     *
     * @param FormBuilderInterface $builder The form builder
     * @param array                $options The options for the form
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bio', TextareaType::class, [
                'label' => 'Bio',
                'required' => true,
            ])
            ->add('activityLocation', TextType::class, [
                'label' => 'Activity Location',
                'required' => true,
            ])
            ->add('coveredArea', TextType::class, [
                'label' => 'Covered Area',
                'required' => true,
            ])
            ->add('portfolioUrl', UrlType::class, [
                'label' => 'Portfolio URL (optional)',
                'required' => false,
            ])
            ->add('professionalType', TextType::class, [
                'label' => 'Professional Type',
                'required' => true,
            ]);
    }

    /**
     * Configures the options for this form type.
     *
     * @param OptionsResolver $resolver The resolver for the form options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProfessionalProfile::class,
        ]);
    }
}