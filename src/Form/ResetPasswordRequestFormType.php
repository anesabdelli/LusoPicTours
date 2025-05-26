<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Class ResetPasswordRequestFormType
 *
 * This form type handles the password reset request process, collecting the user's email address.
 */
class ResetPasswordRequestFormType extends AbstractType
{
    /**
     * Builds the password reset request form with an email field.
     *
     * @param FormBuilderInterface $builder The form builder instance.
     * @param array                $options The form options.
     *
     * @return void
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => ['class' => 'form-input'],
            ]);
    }

    /**
     * Configures the options for the form.
     *
     * @param OptionsResolver $resolver The options resolver instance.
     *
     * @return void
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}