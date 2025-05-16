<?php
// src/Form/BookingSearchFilterFormType.php
namespace App\Form;

use App\Model\BookingFilterData;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;

class BookingSearchFilterFormType extends AbstractSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // generic keyword + location
        parent::buildForm($builder, $options);

        // booking‑specific
        $builder
            ->add('status', ChoiceType::class, [
                'required' => false,
                'label'    => 'Status',
                'placeholder' => 'All',
                'choices' => [
                    'Pending' => 'pending',
                    'Confirmed' => 'confirmed',
                    'Cancelled' => 'cancelled',
                    'Completed' => 'completed',
                    'Refunded' => 'refunded',
                ],
            ])
            ->add('fromDate', DateType::class, [
                'required' => false,
                'widget'   => 'single_text',
                'label'    => 'From date',
            ])
            ->add('toDate', DateType::class, [
                'required' => false,
                'widget'   => 'single_text',
                'label'    => 'To date',
            ])
            ->add('sortBy', ChoiceType::class, [
                'choices'  => [
                    'Newest first' => 'newest',
                    'Oldest first' => 'oldest',
                    'Status'       => 'status',
                ],
                'required' => false,
                'placeholder' => 'Sort by',
                'label'    => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'      => BookingFilterData::class,
            'method'          => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
