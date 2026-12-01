/**
 * Animations du portail public REPES : révélation au défilement,
 * compteurs animés et carrousel photographique du hero.
 * Respecte prefers-reduced-motion : aucune animation si l'utilisateur la refuse.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Révélation progressive des éléments marqués [data-reveal] */
function initReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;
    if (reducedMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-revealed'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach((el) => observer.observe(el));
}

/* Compteurs animés : [data-counter] avec valeur finale dans data-counter */
function animateCounter(el) {
    const target = parseInt(el.dataset.counter, 10);
    if (isNaN(target)) return;
    if (reducedMotion) {
        el.textContent = target.toLocaleString('fr-FR');
        return;
    }
    const duration = 1400;
    const start = performance.now();
    function tick(now) {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.round(target * eased).toLocaleString('fr-FR');
        if (progress < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (!counters.length) return;
    if (!('IntersectionObserver' in window)) {
        counters.forEach(animateCounter);
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });
    counters.forEach((el) => observer.observe(el));
}

export function initRepesAnimations() {
    initReveal();
    initCounters();
}

/**
 * Carrousel du hero : enregistré comme composant Alpine `heroCarousel`.
 * Les diapositives sont rendues côté serveur dans le DOM ; le composant
 * ne pilote que la visibilité, la progression et la navigation.
 */
export function registerHeroCarousel(Alpine) {
    Alpine.data('heroCarousel', () => ({
        current: 0,
        timer: null,
        paused: false,
        count: 0,
        init() {
            this.count = this.$root.querySelectorAll('[data-slide]').length;
            this.syncVideos();
            if (this.count <= 1 || reducedMotion) return;
            this.scheduleNext();
        },
        durationOf(index) {
            const slide = this.$root.querySelectorAll('[data-slide]')[index];
            const d = slide ? parseInt(slide.dataset.duration || '6000', 10) : 6000;
            return Math.min(15000, Math.max(3000, isNaN(d) ? 6000 : d));
        },
        scheduleNext() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                if (!this.paused) this.next();
                else this.scheduleNext();
            }, this.durationOf(this.current));
        },
        goTo(index) {
            this.current = ((index % this.count) + this.count) % this.count;
            this.scheduleNext();
            this.syncVideos();
        },
        // Les videos d'arriere-plan ne jouent que sur la diapositive visible
        syncVideos() {
            this.$root.querySelectorAll('[data-slide]').forEach((slide, i) => {
                const vid = slide.querySelector('[data-hero-video]');
                if (!vid) return;
                if (i === this.current && !reducedMotion) {
                    vid.play().catch(() => {});
                } else {
                    vid.pause();
                }
            });
        },
        next() {
            this.goTo(this.current + 1);
        },
        previous() {
            this.goTo(this.current - 1);
        },
        pause() {
            this.paused = true;
        },
        resume() {
            this.paused = false;
        },
        isActive(index) {
            return this.current === index;
        },
    }));
}
