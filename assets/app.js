import './stimulus_bootstrap.js';
import './chatbot.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

document.addEventListener('turbo:load', () => {
    $('.ui.dropdown').dropdown();
});
