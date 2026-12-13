<?php

namespace App\Form;

use App\Enum\CarSort;
use App\Enum\Fuel;
use App\Model\CarFilter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CarFilterType extends AbstractType
{
    private const KILOMETERS_MAX = [20000, 50000, 100000, 150000];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('brand', ChoiceType::class, [
                'label' => 'Marque',
                'required' => false,
                'placeholder' => 'Toutes',
                'choices' => array_combine($options['brands'], $options['brands']),
            ])
            ->add('fuel', EnumType::class, [
                'label' => 'Carburant',
                'class' => Fuel::class,
                'required' => false,
                'placeholder' => 'Tous',
                'choice_label' => static fn (Fuel $fuel) => $fuel->label(),
            ])
            ->add('kilometersMax', ChoiceType::class, [
                'label' => 'Kilométrage',
                'required' => false,
                'placeholder' => 'Indifférent',
                'choices' => array_combine(
                    array_map(static fn (int $km) => 'Moins de '.number_format($km, 0, ',', ' ').' km', self::KILOMETERS_MAX),
                    self::KILOMETERS_MAX,
                ),
            ])
            ->add('priceMin', IntegerType::class, [
                'label' => 'Prix min (€)',
                'required' => false,
                'attr' => ['min' => 0, 'step' => 1000, 'placeholder' => 'Min'],
            ])
            ->add('priceMax', IntegerType::class, [
                'label' => 'Prix max (€)',
                'required' => false,
                'attr' => ['min' => 0, 'step' => 1000, 'placeholder' => 'Max'],
            ])
            ->add('sort', EnumType::class, [
                'label' => 'Trier par',
                'class' => CarSort::class,
                'choice_label' => static fn (CarSort $sort) => $sort->label(),
                // missing from the URL (e.g. ?brand=Peugeot) → default sort instead of null
                'empty_data' => CarSort::Recent->value,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CarFilter::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'brands' => [],
        ]);
        $resolver->setAllowedTypes('brands', 'string[]');
    }

    /** No prefix: fields appear as ?brand=…&fuel=… in the URL. */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
