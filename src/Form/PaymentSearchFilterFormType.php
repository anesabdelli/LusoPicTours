<?php
namespace App\Form;

use App\Model\PaymentFilterData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentSearchFilterFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('keywords', SearchType::class, [
                'required' => false,
                'label' => 'Keywords',
                'attr' => ['placeholder' => 'Transaction ID, Notes...'],
            ])
            ->add('location', SearchType::class, [
                'required' => false,
                'label' => 'Location',
            ])
            ->add('minAmount', NumberType::class, [
                'required' => false,
                'label' => 'Min Amount',
            ])
            ->add('maxAmount', NumberType::class, [
                'required' => false,
                'label' => 'Max Amount',
            ])
            ->add('paymentMethod', ChoiceType::class, [
                'choices' => [
                    'Stripe' => 'stripe',
                    'PayPal' => 'paypal',
                    // TODO : add all supported methods
                ],
                'required' => false,
                'placeholder' => 'All Methods',
                'label' => 'Payment Method',
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Pending' => 'pending',
                    'Completed' => 'completed',
                    'Cancelled' => 'cancelled',
                    'Refunded' => 'refunded',
                    // TODO : add other potential statuses
                ],
                'required' => false,
                'placeholder' => 'All Statuses',
                'label' => 'Status',
            ])
            ->add('sortBy', ChoiceType::class, [
                'choices' => [
                    'Newest' => 'newest',
                    'Amount: Low to High' => 'amount_asc',
                    'Amount: High to Low' => 'amount_desc',
                ],
                'required' => false,
                'placeholder' => 'Sort by',
                'label' => false,
            ])
            // Optionally add a submit button if you want:
            // ->add('submit', SubmitType::class, [
            //     'label' => 'Filter',
            // ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentFilterData::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'payment_method_choices' => [],
            'status_choices' => [],
        ]);
    }
}
