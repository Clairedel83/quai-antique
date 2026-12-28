import './stimulus_bootstrap.js';
import './styles/app.css';
import './styles/responsive.css';

const piste = document.querySelector('#galerie-chef-piste');

if(piste){
    const galerie = piste.closest('.galerie-chef');
    const cartes = galerie.querySelectorAll('.galerie-chef-carte');
    const boutonPrecedent = galerie.querySelector('.galerie-chef-precedent');
    const boutonSuivant = galerie.querySelector('.galerie-chef-suivant');
    const reperes = galerie.querySelector('.galerie-chef-reperes');

    let positions = [];

    function trouverPositionActive() {
        let indexActif = 0;

        // Cherche la position la plus proche du défilement actuel.
        positions.forEach((position, index) => {
            const distance = Math.abs(piste.scrollLeft - position);
            const distanceActive = Math.abs(piste.scrollLeft - positions[indexActif]);

            if (distance < distanceActive) {
                indexActif = index;
            }
        });

        return indexActif;
    }

    function actualiserNavigation() {
        const indexActif = trouverPositionActive();

        // Met à jour le point actif après un clic ou un balayage.
        reperes.querySelectorAll('button').forEach((point, index) => {
            point.setAttribute('aria-current', index === indexActif ? 'true' : 'false');
        });

        // Désactive les flèches aux extrémités du carrousel.
        boutonPrecedent.disabled = indexActif === 0;
        boutonSuivant.disabled = indexActif === positions.length - 1;
    }

    function afficherPosition(index) {
        const mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        piste.scrollTo({
            left: positions[index],
            behavior: mouvementReduit ? 'instant' : 'smooth',
        });
    }

    function initialiserNavigation() {
        const finDuDefilement = piste.scrollWidth - piste.clientWidth;
        const debutDeLaPiste = cartes[0].offsetLeft;

        // Limite la position de chaque carte à la fin réelle du défilement.
        const positionsDesCartes = Array.from(cartes, carte => {
            const position = carte.offsetLeft - debutDeLaPiste;
            return Math.min(position, finDuDefilement);
        });

        // Enlève les doublons quand plusieurs cartes sont visibles à la fin.
        positions = [...new Set(positionsDesCartes)];

        // Recrée les points si leur nombre change entre mobile et ordinateur.
        if (reperes.childElementCount !== positions.length) {
            reperes.replaceChildren();

            positions.forEach((position, index) => {
                const point = document.createElement('button');
                point.type = 'button';
                point.className = 'galerie-chef-point';
                point.setAttribute('aria-label', `Position ${index + 1} sur ${positions.length}`);
                point.setAttribute('aria-controls', piste.id);
                point.addEventListener('click', () => afficherPosition(index));

                reperes.appendChild(point);
            });
        }

        const navigationNecessaire = positions.length > 1;
        boutonPrecedent.hidden = !navigationNecessaire;
        boutonSuivant.hidden = !navigationNecessaire;
        reperes.hidden = !navigationNecessaire;

        actualiserNavigation();
    }

    boutonPrecedent.addEventListener('click', () => {
        afficherPosition(trouverPositionActive() - 1);
    });

    boutonSuivant.addEventListener('click', () => {
        afficherPosition(trouverPositionActive() + 1);
    });

    piste.addEventListener('scroll', actualiserNavigation);

    // Recalcule les positions quand la largeur de la piste change.
    initialiserNavigation();
    const redimensionnement = new ResizeObserver(initialiserNavigation);
    redimensionnement.observe(piste);
}