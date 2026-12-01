<?php

namespace App\Form;

use App\Entity\PickupPoint;
use App\Entity\TimeSlot;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TimeSlotType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('pickupPoint', EntityType::class, [
                'class' => PickupPoint::class,
                'choice_label' => 'name',
                'label' => 'Point de retrait',
                'placeholder' => 'Choisir un point de retrait',
            ])
            ->add('startAt', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'label' => 'Début',
            ])
            ->add('endAt', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'label' => 'Fin',
            ])
            ->add('capacity', IntegerType::class, [
                'label' => 'Capacité (commandes max)',
                'attr' => ['min' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TimeSlot::class]);
    }
}