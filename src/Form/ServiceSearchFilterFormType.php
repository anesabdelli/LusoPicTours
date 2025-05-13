<?php
// src/Form/ServiceSearchFilterFormType.php
namespace App\Form;

use Symfony\Component\Form\FormBuilderInterface;

class ServiceSearchFilterFormType extends AbstractSearchFilterFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        // Add any additional specific filters here (e.g., for service category or type)
    }
}
