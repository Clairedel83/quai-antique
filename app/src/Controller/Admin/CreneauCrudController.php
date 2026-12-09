<?php

namespace App\Controller\Admin;

use App\Entity\Creneau;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;

class CreneauCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Creneau::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Créneau')
            ->setEntityLabelInPlural('Créneaux')
        ;
    }
    
    public function configureFields(string $pageName): iterable
    {
        return [
            ChoiceField::new('jourSemaine')->setLabel('Jour')->setChoices([
                'Lundi' => 1,
                'Mardi' => 2,
                'Mercredi' => 3,
                'Jeudi' => 4,
                'Vendredi' => 5,
                'Samedi' => 6,
                'Dimanche' => 7,                
            ])->setRequired(true),
            ChoiceField::new('horaire')->setLabel('Horaire')->setChoices([
                '12h00' => '12:00',
                '12h30' => '12:30',
                '13h00' => '13:00',
                '19h00' => '19:00',
                '19h30' => '19:30',
                '20h00' => '20:00'
            ])->setRequired(true)->onlyOnForms(),
            TimeField::new('heure')->setLabel('Horaire')->hideOnForm(),
            IntegerField::new('capaciteMax')->setLabel('Capacité maximum'),
        ];
    }
    
}
