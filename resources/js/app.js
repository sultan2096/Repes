import './bootstrap';
import Alpine from '@alpinejs/csp';
import { initRepesAnimations, registerHeroCarousel } from './repes-animations';

window.Alpine = Alpine;
registerHeroCarousel(Alpine);
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRepesAnimations);
} else {
    initRepesAnimations();
}
