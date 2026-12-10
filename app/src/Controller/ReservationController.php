<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\CreneauRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReservationController extends AbstractController
{
    // fournit les créneaux disponibles à JS pour l'affichage dynamique
    #[Route('/reservation/creneau', name: 'app_reservation_creneaux')]
    public function calculCreneau(Request $request, CreneauRepository $creneauRepository, ReservationRepository $reservationRepository): JsonResponse
    {
        // Lit la date envoyée par JavaScript après ?dateVisite= dans l'URL
        $dateChoisie = $request->query->getString('dateVisite');

        // convertis en format lu par PHP (année-mois-jour)
        $dateFormatee = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateChoisie);

        // Le format N donne le jour de la semaine (lundi = 1, dimanche = 7).
        $jourSemaine = (int) $dateFormatee->format('N');

        // récupère les créneaux dans la BDD et les trie du plus tôt au plus tard
        $creneaux = $creneauRepository->findBy(
            ['jourSemaine' => $jourSemaine],
            ['heure' => 'ASC']
        );

        // prépare la liste à envoyer à JS
        $infosCreneau = [];

        foreach($creneaux as $creneau) {
            // récupère les réservations de ce créneau à cette date précise
            $reservations = $reservationRepository->findBy([
                'creneau' => $creneau,
                'dateVisite' => $dateFormatee,
            ]);

            $reservationsEffectuees = 0;
            // pour chaque réservation effectuée, ajoute le nombre de couverts au total
            foreach ($reservations as $reservation) {
                $reservationsEffectuees += $reservation->getNombreCouverts();
            }

            $capaciteMax = $creneau->getCapaciteMax();
            $capaciteRestante = $capaciteMax - $reservationsEffectuees;

            $infoCreneau = [
                'id' => $creneau->getId(),
                'heure' => $creneau->getHeure()->format('H:i'),
                'capaciteRestante' => $capaciteRestante
            ];

            $infosCreneau[] = $infoCreneau;
        }

        // renvoie les données en JSON
        return $this->json($infosCreneau);
    }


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
