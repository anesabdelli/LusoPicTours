<?php

namespace App\Form;

use App\Entity\ProfessionalProfile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminProfessionalProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bio', TextareaType::class, [
                'required' => false,
                'label' => 'Bio',
            ])
            ->add('professionalType', TextType::class, [
                'required' => false,
                'label' => 'Type professionnel',
            ])
            ->add('activityLocation', TextType::class, [
                'required' => false,
                'label' => 'Lieu d\'activité',
            ])
            ->add('portfolioUrl', TextType::class, [
                'required' => false,
                'label' => 'URL du portfolio',
            ])
            ->add('isVisible', CheckboxType::class, [
                'required' => false,
                'label' => 'Compte visible',
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Approuvé' => true,
                    'Refusé' => false,
                ],
                'label' => 'Statut du compte',
                'placeholder' => false,
                'required' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProfessionalProfile::class,
        ]);
    }
}
