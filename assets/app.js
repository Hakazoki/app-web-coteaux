import './stimulus_bootstrap.js';
import './chatbot.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import "./styles/app.css";

const initFomantic = () => {
    $(".ui.dropdown").dropdown();
};
document.addEventListener("turbo:load", initFomantic);
initFomantic();
document.addEventListener("turbo:load", () => {
    $(".ui.dropdown").dropdown();
});

$(document).on("click", "[data-modale]", function (event) {
    event.preventDefault();
    $($(this).data("modale")).modal("show");
});

// validation du panier : n'affiche que les créneaux du lieu de retrait choisi
$(document).on("change", "#choix-point", function () {
    const point = this.value;
    const creneaux = document.getElementById("choix-creneau");
    let disponibles = 0;

    for (const option of creneaux.querySelectorAll("option[data-point]")) {
        const visible = option.dataset.point === point;
        option.hidden = !visible;
        option.disabled = !visible;
        disponibles += visible ? 1 : 0;
    }

    creneaux.value = "";
    creneaux.disabled = disponibles === 0;
    creneaux.options[0].textContent = !point
        ? "Choisissez d'abord un lieu"
        : disponibles === 0 ? "Aucun créneau disponible pour ce lieu" : "Choisissez un créneau";
});

// boutons Plus d'informations des producteurs
$(document).on("click", "[id^='open-modal-']", function () {
    $("#" + this.id.replace("open-modal-", "mon-modal-")).modal("show");
});
