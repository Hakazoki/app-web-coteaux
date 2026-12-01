<?php

namespace App\Form;

use App\Entity\PickupPoint;
use App\Enum\PickupLocation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PickupPointType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('address', TextType::class, ['label' => 'Adresse', 'required' => false])
            ->add('location', EnumType::class, [
                'class' => PickupLocation::class,
                'choice_label' => fn(PickupLocation $location) => $location->value,
                'label' => 'Lieu',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PickupPoint::class]);
    }
}