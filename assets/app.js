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

// boutons Plus d'informations des producteurs
$(document).on("click", "[id^='open-modal-']", function () {
    $("#" + this.id.replace("open-modal-", "mon-modal-")).modal("show");
});
