<?php

namespace App\Form\pro;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\All;

class ProServiceFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Service Title',
                'attr' => ['class' => 'form-input', 'placeholder' => 'Enter service title'],
                'constraints' => [
                    new NotBlank(['message' => 'Title cannot be empty']),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 5,
                    'placeholder' => 'Describe your service...'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Description cannot be empty']),
                ],
            ])
            ->add('serviceType', ChoiceType::class, [
                'label' => 'Service Type',
                'attr' => ['class' => 'form-input'],
                'choices' => [
                    'Tour' => 'Tour',
                    'Guide' => 'Guide',
                    'Transport' => 'Transport',
                ],
                'placeholder' => 'Select service type',
                'constraints' => [
                    new NotBlank(['message' => 'Service type cannot be empty']),
                ],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Price (€)',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Enter price in euros'
                ],
                'currency' => 'EUR',
                'constraints' => [
                    new NotBlank(['message' => 'Price cannot be empty']),
                    new Positive(['message' => 'Price must be a positive number']),
                ],
            ])
            ->add('duration', NumberType::class, [
                'label' => 'Duration (minutes)',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Enter duration in minutes'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Duration cannot be empty']),
                    new Positive(['message' => 'Duration must be a positive number']),
                ],
            ])
            ->add('availability', ChoiceType::class, [
                'label' => 'Available Days',
                'attr' => ['class' => 'form-input availability'],
                'choices' => [
                    'Monday' => 'Monday',
                    'Tuesday' => 'Tuesday',
                    'Wednesday' => 'Wednesday',
                    'Thursday' => 'Thursday',
                    'Friday' => 'Friday',
                    'Saturday' => 'Saturday',
                    'Sunday' => 'Sunday',
                ],
                'multiple' => true,
                'expanded' => true,
                'constraints' => [
                    new Count([
                        'min' => 1,
                        'minMessage' => 'Please select at least one availability option'
                    ]),
                ],
            ])
            ->add('location', TextType::class, [
                'label' => 'Location',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Enter service location'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Location cannot be empty']),
                ],
            ])
            ->add('serviceImages', FileType::class, [
                'label' => 'Service Images',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => [
                    'class' => 'form-input',
                    'accept' => 'image/*',
                    'data-max-files' => 5
                ],
                'constraints' => [
                    new All([
                        'constraints' => [
                            new File([
                                'maxSize' => '5M',
                                'mimeTypes' => [
                                    'image/jpeg',
                                    'image/png',
                                    'image/gif'
                                ],
                                'mimeTypesMessage' => 'Please upload a valid image (JPEG, PNG, GIF)',
                            ])
                        ]
                    ]),
                    new Count([
                        'max' => 5,
                        'maxMessage' => 'You cannot upload more than {{ limit }} images'
                    ])
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
            'csrf_protection' => false,
        ]);
    }
}