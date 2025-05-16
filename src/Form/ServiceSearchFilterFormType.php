<?php
namespace App\Form;

use App\Model\ServiceFilterData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ServiceSearchFilterFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('keywords', SearchType::class, [
                'required' => false,
                'label' => 'Keywords',
            ])
            ->add('location', SearchType::class, [
                'required' => false,
                'label' => 'Location',
            ])
            ->add('serviceType', ChoiceType::class, [
                'choices' => $options['service_type_choices'],
                'required' => false,
                'placeholder' => 'All Types',
                'label' => 'Type',
            ])
            ->add('minPrice', NumberType::class, [
                'required' => false,
                'label' => 'Min Price',
            ])
            ->add('maxPrice', NumberType::class, [
                'required' => false,
                'label' => 'Max Price',
            ])
            ->add('sortBy', ChoiceType::class, [
                'choices' => [
                    'Newest' => 'newest',
                    'Price: Low to High' => 'price_asc',
                    'Price: High to Low' => 'price_desc',
                ],
                'required' => false,
                'placeholder' => 'Sort by',
                'label' => false,
            ])
            ->add('minRating', ChoiceType::class, [
                'label' => 'Minimum Rating',
                'required' => false,
                'placeholder' => 'Any',
                'choices' => [
                    '1★ and up' => 1,
                    '2★ and up' => 2,
                    '3★ and up' => 3,
                    '4★ and up' => 4,
                    '5★ only' => 5,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ServiceFilterData::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'service_type_choices' => [],
        ]);
    }
}
