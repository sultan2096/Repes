import './bootstrap';
import Alpine from '@alpinejs/csp';
import { initRepesAnimations, registerHeroCarousel } from './repes-animations';
import { registerRepesChatbot } from './repes-chatbot';

window.Alpine = Alpine;
registerHeroCarousel(Alpine);
registerRepesChatbot(Alpine);
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRepesAnimations);
} else {
    initRepesAnimations();
}
