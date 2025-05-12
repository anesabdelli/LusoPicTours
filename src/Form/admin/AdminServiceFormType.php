<?php

namespace App\Form\admin;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminServiceFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('description', TextareaType::class, ['required' => false])
            ->add('serviceType', TextType::class, ['required' => false])
            ->add('price', NumberType::class, ['required' => false])
            ->add('duration', NumberType::class, ['required' => false])
            ->add('location', TextType::class, ['required' => false])
            ->add('isApproved', ChoiceType::class, [
                'choices' => [
                    '⏳ En attente' => null,
                    '✅ Approuvé' => true,
                    '❌ Refusé' => false,
                ],
                'required' => false,
                'label' => 'Statut',
            ])
            ->add('isVisible', CheckboxType::class, ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
        ]);
    }
}

