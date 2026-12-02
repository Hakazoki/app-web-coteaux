// Ouvrir / fermer le popup
document.addEventListener('click', (e) => {
    const chatbot = e.target.closest('.chatbot');
    if (!chatbot) return;

    if (e.target.closest('.chatbot-toggle') || e.target.closest('.chatbot-close')) {
        const win = chatbot.querySelector('.chatbot-window');
        win.hidden = !win.hidden;
        if (!win.hidden) chatbot.querySelector('input').focus();
    }
});

// Échanges de la page en cours (un seul popup par page)
const historique = [];

// Envoyer un message
document.addEventListener('submit', async (e) => {
    const form = e.target.closest('.chatbot-form');
    if (!form) return;
    e.preventDefault();

    const chatbot = form.closest('.chatbot');
    const input = form.querySelector('input');
    const button = form.querySelector('button');
    const messages = chatbot.querySelector('.chatbot-messages');
    const text = input.value.trim();
    if (!text) return;

    addMessage(messages, text, 'user');
    input.value = '';
    button.classList.add('loading', 'disabled');

    const loading = document.createElement('div');
    loading.className = 'ui active mini inline loader';
    messages.appendChild(loading);
    messages.scrollTop = messages.scrollHeight;

    try {
        const res = await fetch(chatbot.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            // debut : premier message de la conversation, le serveur réextrait alors le stock en CSV
            // historique : derniers échanges, pour que le bot suive le fil de la conversation
            body: JSON.stringify({ message: text, debut: !chatbot.dataset.conversation, historique: historique.slice(-6) }),
        });
        const data = await res.json();
        chatbot.dataset.conversation = 'en cours';
        loading.remove();
        addMessage(messages, data.reply ?? data.error ?? 'Erreur inconnue', 'bot');
        if (data.reply) {
            historique.push({ role: 'user', content: text }, { role: 'assistant', content: data.reply });
        }
    } catch {
        loading.remove();
        addMessage(messages, 'Impossible de contacter le serveur.', 'bot');
    } finally {
        button.classList.remove('loading', 'disabled');
        input.focus();
    }
});

function addMessage(container, text, type) {
    const div = document.createElement('div');
    // Client : segment vert aligné à droite / Bot : segment blanc
    div.className = type === 'user'
        ? 'ui green inverted right aligned segment'
        : 'ui segment';
    div.style.whiteSpace = 'pre-wrap';
    div.textContent = text; // protège contre l'injection de HTML
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
    return div;
}