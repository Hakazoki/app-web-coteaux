import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['ligne', 'sousTotal', 'info', 'total', 'vide', 'contenu'];
    static values = { jeton: String, stockMessage: String };

    async changer(event) {
        const champ = event.target;
        const ligne = champ.closest('tr');
        const demandee = Math.max(0, parseInt(champ.value, 10) || 0);

        const etat = await this.envoyer(ligne.dataset.urlModifier, { quantite: demandee });
        if (!etat) {
            return;
        }

        champ.value = etat.quantite;
        ligne.querySelector('[data-panier-target="sousTotal"]').textContent = etat.sousTotal;
        ligne.querySelector('[data-panier-target="info"]').textContent =
            etat.quantite < demandee ? this.stockMessageValue.replace('%count%', etat.stock) : '';
        this.mettreAJour(etat, ligne);
    }

    async retirer(event) {
        event.preventDefault();
        const formulaire = event.target;
        const etat = await this.envoyer(formulaire.action, {});
        if (etat) {
            this.mettreAJour(etat, formulaire.closest('tr'));
        }
    }

    async envoyer(url, donnees) {
        const reponse = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': this.jetonValue,
            },
            body: JSON.stringify(donnees),
        });
        if (!reponse.ok) {
            window.location.reload();
            return null;
        }

        return reponse.json();
    }

    mettreAJour(etat, ligne) {
        if (etat.quantite === 0) {
            ligne.remove();
        }
        if (this.hasTotalTarget) {
            this.totalTarget.textContent = etat.total;
        }

        const compteur = document.getElementById('compteur-panier');
        if (compteur) {
            compteur.textContent = etat.nombreArticles;
            compteur.hidden = etat.nombreArticles === 0;
        }

        if (this.ligneTargets.length === 0) {
            this.contenuTarget.hidden = true;
            this.videTarget.hidden = false;
        }
    }
}
