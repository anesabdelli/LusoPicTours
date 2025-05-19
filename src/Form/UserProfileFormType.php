<?php
// src/Form/UserProfileFormType.php
namespace App\Form;

use App\Entity\User;
use App\Form\Type\ImageUploadType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{FileType, TextType, ChoiceType};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class)
            ->add('lastName', TextType::class)
            ->add('email', TextType::class, [
                'disabled' => true,   // disables editing, but still shows the email
                'label' => 'Email Address'
            ])
            ->add('language', ChoiceType::class, [
                'choices' => [
                    'English' => 'en',
                    'French' => 'fr',
                    'Arabic' => 'ar',
                    // TODO : add more languages
                ],
            ])
            ->add('profilePicture', ImageUploadType::class, [
                'label' => 'Upload Profile Picture',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}
