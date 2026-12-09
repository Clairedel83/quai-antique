<?php

namespace App\Form;

use App\Entity\Creneau;
use App\Entity\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateVisite', null, [
                'widget' => 'single_text'
            ])
            ->add('nombreCouverts')
            ->add('nom')
            ->add('prenom')
            ->add('email')
            ->add('telephone')
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
