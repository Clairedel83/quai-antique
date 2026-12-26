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

// désactive l'input du nombre de couverts tant que l'heure est ''
nombreCouverts.disabled = heure.value === '';

// Sur un formulaire vide, aucun horaire ne peut encore être choisi.
if (dateVisite.value === '') {
    heure.replaceChildren(new Option('Choisissez d’abord une date', ''));
    heure.disabled = true;
}

dateVisite.addEventListener('change', async () => {
    const dateChoisie = dateVisite.value;
    
    // Retire les horaires de l'ancienne date et bloque le menu.
    heure.replaceChildren(new Option('Choisissez d’abord une date', ''));
    heure.disabled = true;

    // vide le nombre de couverts et désactive le champ
    nombreCouverts.value = '';
    nombreCouverts.disabled = true;
    nombreCouverts.removeAttribute('max');
    message.style.display = 'none';

    // Si la date est vide, le menu reste bloqué et le fetch est sauté.
    if (dateChoisie === '') {
        return;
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
        
        // Active le menu seulement si Symfony a renvoyé au moins un horaire.
        heure.disabled = horaires.length === 0;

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
        nombreCouverts.value = '';
        nombreCouverts.removeAttribute('max');
        nombreCouverts.disabled = true;
        return;
    }

    // récupère l'heure choisie
    let heureSelectionnee = heure.selectedOptions[0];

    // affiche la div avec message sur le nombre de places restantes
    message.style.display = 'block';
    messageCapaciteRestante.textContent = heureSelectionnee.dataset.capaciteRestante;

    // ------------ MISE A JOUR DU NOMBRE DE COUVERTS --------------
    nombreCouverts.max = heureSelectionnee.dataset.capaciteRestante;

    // Le champ s’active s’il reste des places et reste bloqué si le créneau est complet
    nombreCouverts.disabled = Number(heureSelectionnee.dataset.capaciteRestante) <= 0;

})




