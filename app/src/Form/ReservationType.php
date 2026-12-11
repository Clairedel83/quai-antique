<?php

namespace App\Form;

use App\Entity\Creneau;
use App\Entity\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateVisite', DateType::class, [
                'label' => 'Date de la réservation :',
                'input' => 'datetime_immutable',
                 'constraints' => [
                    new Assert\NotBlank(
                        message : 'Veuillez renseigner la date souhaitée.'
                    )
                ]               
            ])
            ->add('creneau', EntityType::class, [
                'class' => Creneau::class,
                'label' => 'Heure de réservation :',
                'placeholder' => 'Choisissez un horaire',
                'choice_label' => static fn (Creneau $creneau): string =>
                    $creneau->getHeure()->format('H:i'),
                'constraints' => [
                    new Assert\NotBlank(message: 'Veuillez choisir un horaire.'),
                ],
            ])

            ->add('nombreCouverts', IntegerType::class, [
                'label' => 'Nombre de couverts :',
                'constraints' => [
                    new Assert\NotBlank(
                        message : 'Veuillez renseigner le nombre de couverts.'
                    )
                ],
                'attr' => [
                    'min' => 1,
                ]
            ])

            ->add('nom', TextType::class, [
                'label' => 'Nom :',
                'constraints' => [
                    new Assert\Length(
                        min: 2,
                        max: 30,
                        minMessage: "Le nom doit contenir au moins {{ limit }} caractères.",
                        maxMessage: "Le nom doit contenir au maximum {{ limit }} caractères."
                    ),
                    new Assert\NotBlank(
                        message: 'Veuillez renseigner votre nom.'
                    )
                ],
                'attr' => [
                    'placeholder' => "Nom",
                    'minlength' => 2,
                    'maxlength' => 30
                ]
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom :',
                'constraints' => [
                    new Assert\Length(
                        min: 2,
                        max: 30,
                        minMessage: "Le prénom doit contenir au moins {{ limit }} caractères.",
                        maxMessage: "Le prénom doit contenir au maximum {{ limit }} caractères."
                    ),
                    new Assert\NotBlank(
                        message: 'Veuillez renseigner votre prénom.'
                    )
                ],
                'attr' => [
                    'placeholder' => "Prénom",
                    'minlength' => 2,
                    'maxlength' => 30
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse email :',
                'attr' => [
                    'placeholder' => "Adresse email",
                    'maxlength' => 180,
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez renseigner votre adresse email.'
                    ),

                    new Assert\Email(
                        message: 'Veuillez renseigner une adresse email valide.'
                    ),

                    new Assert\Length(
                        max: 180,
                        maxMessage: 'L’adresse email ne doit pas dépasser {{ limit }} caractères.'
                    ),
                ],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone :',
                'attr' => [
                    'placeholder' => "Téléphone"
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez renseigner votre numéro de téléphone.'
                    ),
                    new Assert\Regex(
                        pattern: '/^[0-9]{10}$/',
                        message: 'Le téléphone doit contenir 10 chiffres.'
                    ),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Réserver',
                'attr' => [
                    'class' => 'btn-reserver'
                ]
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
