<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Form\ReservationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReservationController extends AbstractController
{
    #[Route('/reservation', name: 'app_reservation')]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        // crée une nouvelle réservation
        $reservation = new Reservation();

        // rattache $reservation au formulaire ReservationType
        $form = $this->createForm(ReservationType::class, $reservation);

        // récupère les données saisies par l'utilisateur
        $form->handleRequest($request);

        // met à jour la BDD
        if($form->isSubmitted() && $form->isValid()){
            $entityManager->persist($reservation);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Votre réservation a bien été envoyée à notre équipe.'
            );
        }

        return $this->render('reservation/index.html.twig', [
            'reservationForm' => $form->createView()
        ]);
    }
}
