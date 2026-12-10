// récupère l'input du nombre de couverts
const nombreCouverts = document.querySelector('#reservation_nombreCouverts');

// ----------- Choix de date -------------

// convertir la date du jour en date format input
const today = new Date().toISOString().split('T')[0];

// date minimum = date du jour
let dateVisite = document.querySelector('#reservation_dateVisite');

dateVisite.min = today;

// affichage des horaires disponibles en fonction de la date choisie
let heure = document.querySelector('#reservation_creneau');

dateVisite.addEventListener('change', async () => {
    let dateChoisie = dateVisite.value;
    
    // si l'utilisateur change de choix, remet à 0 les horaires
    if(dateVisite != dateChoisie){
        heure.value = '';
        nombreCouverts.value = '';
        message.style.display = 'none';
    }

    // JS interroge Symfony pour obtenir les créneaux issus de la BDD
    // pour obtenir les créneaux d'une date donnée, il la précise dans l'URL après ? avec la variable paramètres, par exemple dateVisite = 2026-12-10
    const parametres = new URLSearchParams({ dateVisite: dateChoisie });

    try{
        // fetch récupère les données envoyées par Symfony en fonction du paramètre envoyé : les créneaux selon la date choisie
        const reponse = await fetch(`/reservation/creneau?${parametres}`);

        // fetch peut recevoir une réponse HTTP 400 ou 500.
        // On transforme ces réponses en erreurs pour les traiter dans catch.
        if (!reponse.ok) {
            throw new Error(`Impossible de charger les créneaux (HTTP ${reponse.status})`);
        }

        // Lit le JSON reçu et le transforme en tableau JavaScript.
        const horaires = await reponse.json();
        
        // Efface les anciennes options et ajoute le message par défaut.
        heure.replaceChildren(new Option('Choisissez un horaire', ''));

        for(const horaire of horaires){
            // pour chaque horaire envoyé par Symfony, ajoute une option sélectionnable dans l'input de l'heure avec comme paramètre (le texte visible, l'id du créneau)
            const option = new Option(horaire.heure, String(horaire.id))

            // garde en mémoire la capacité restante de chaque horaire
            option.dataset.capaciteRestante = String(horaire.capaciteRestante);
            heure.add(option);
        }

    } catch(erreur){
        console.error(erreur);
    }
})


// --------- AFFICHE LA CAPACITE RESTANTE DU CRENEAU SELECTIONNE ---------------
// récupère la div qui affiche le message
const message = document.querySelector('.infoNombre');
const messageCapaciteRestante = document.querySelector('#messageCapaciteRestante');
// heure représente l'ensemble des options d'horaires possibles

heure.addEventListener('change', async () => {
    if(heure.value == ''){
        message.style.display = 'none';
        return;
    }

    // récupère l'heure choisie
    let heureSelectionnee = heure.selectedOptions[0];

    // affiche la div avec message sur le nombre de places restantes
    message.style.display = 'block';
    messageCapaciteRestante.textContent = heureSelectionnee.dataset.capaciteRestante;

    // ------------ MISE A JOUR DU NOMBRE DE COUVERTS --------------
    nombreCouverts.min = '1';
    nombreCouverts.max = heureSelectionnee.dataset.capaciteRestante;

})




