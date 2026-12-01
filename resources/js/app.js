import './bootstrap';
import Alpine from '@alpinejs/csp';
import { initRepesAnimations, registerHeroCarousel } from './repes-animations';
import { registerRepesChatbot } from './repes-chatbot';
import { initRepesProfile } from './repes-profile';

window.Alpine = Alpine;
registerHeroCarousel(Alpine);
registerRepesChatbot(Alpine);
Alpine.start();

function boot() {
    initRepesAnimations();
    initRepesProfile();
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}

/* Confirmation des actions sensibles, compatible CSP : <form data-confirm="Message"> */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

/* Soumission automatique au changement, compatible CSP : <input data-autosubmit> */
document.addEventListener('change', (event) => {
    const field = event.target;
    if (field instanceof HTMLElement && field.hasAttribute('data-autosubmit') && field.form) {
        field.form.requestSubmit();
    }
});
