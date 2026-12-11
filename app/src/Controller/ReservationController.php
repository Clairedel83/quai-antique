<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\CreneauRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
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

        foreach ($creneaux as $creneau) {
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
    public function index(Request $request, EntityManagerInterface $entityManager, ReservationRepository $reservationRepository): Response
    {
        // crée une nouvelle réservation
        $reservation = new Reservation();

        // rattache $reservation au formulaire ReservationType
        $form = $this->createForm(ReservationType::class, $reservation);

        // récupère les données saisies par l'utilisateur
        $form->handleRequest($request);


        // met à jour la BDD
        if ($form->isSubmitted() && $form->isValid()) {
            // RECUPERE LES ELEMENTS
            // récupère la date et l'heure de réservation souhaitée + le nombre de couverts
            $dateVisite = $reservation->getDateVisite();
            $creneau = $reservation->getCreneau();
            $nombreCouverts = $reservation->getNombreCouverts();

            // N donne le jour de la semaine (lundi = 1, dimanche = 7).
            $jourSemaine = (int) $dateVisite->format('N');

            // VERIFIE QUE LE CRENEAU CORRESPOND AU JOUR DE LA DATE CHOISIE et que le nombre de couverts est au moins de 1
            if ($creneau->getJourSemaine() !== $jourSemaine) {
                $form->get('creneau')->addError(
                    new FormError('Cet horaire ne correspond pas au jour choisi.')
                );
            } elseif ($nombreCouverts < 1) {
                $form->get('nombreCouverts')->addError(
                    new FormError('Veuillez réserver au moins un couvert.')
                );
            } else {
                // récupère les réservations de ce créneau à cette date précise
                $reservations = $reservationRepository->findBy([
                    'creneau' => $creneau,
                    'dateVisite' => $dateVisite,
                ]);

                // RECALCUL DES PLACES RESTANTES POUR CE CRENEAU, A CETTE DATE
                $reservationsEffectuees = 0;

                // pour chaque réservation effectuée, ajoute le nombre de couverts au total
                foreach ($reservations as $reservationExistante) {
                    $reservationsEffectuees += $reservationExistante->getNombreCouverts();
                }

                $capaciteMax = $creneau->getCapaciteMax();
                $capaciteRestante = $capaciteMax - $reservationsEffectuees;

                // S'il n'y a plus assez de places restantes, redirige SINON enregistre la réservation
                if ($capaciteRestante < $nombreCouverts) {
                    $form->get('nombreCouverts')->addError(
                        new FormError('Il ne reste plus assez de places à cet horaire.')
                    );
                } else {
                    $entityManager->persist($reservation);
                    $entityManager->flush();

                    $this->addFlash(
                        'success',
                        'Votre réservation a bien été envoyée à notre équipe.'
                    );

                    return $this->redirectToRoute('app_reservation');
                }
            }
        }

        return $this->render('reservation/index.html.twig', [
            'reservationForm' => $form->createView()
        ]);
    }
}
