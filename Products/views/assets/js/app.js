/**
 * NutriTunsi - Lightweight Shared UI Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // Sticky navbar scroll shadow
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        const updateNavbar = () => {
            navbar.classList.toggle('scrolled', window.scrollY > 12);
        };
        updateNavbar();
        window.addEventListener('scroll', updateNavbar, { passive: true });
    }

    // Mobile navigation toggle
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navLinks = document.querySelector('[data-nav-links]');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            const isOpen = navLinks.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    // User dropdown toggle
    const userBtn = document.querySelector('[data-user-toggle]');
    const userMenu = document.querySelector('[data-user-dropdown]');
    if (userBtn && userMenu) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = userMenu.classList.toggle('open');
            userBtn.setAttribute('aria-expanded', String(isOpen));
        });
        document.addEventListener('click', (e) => {
            if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                userMenu.classList.remove('open');
                userBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Close menus with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (userMenu && userBtn) {
                userMenu.classList.remove('open');
                userBtn.setAttribute('aria-expanded', 'false');
            }
            if (navLinks && navToggle) {
                navLinks.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Subtle scroll reveal for cards and stats
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const targets = document.querySelectorAll('.card, .stat-card');
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

        targets.forEach((el, idx) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                el.classList.add('is-visible');
            } else {
                el.classList.add('reveal');
                el.style.transitionDelay = `${Math.min((idx % 3) * 50, 120)}ms`;
                observer.observe(el);
            }
        });
    }

    // Dismissible alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });
    setTimeout(() => {
        document.querySelectorAll('.alert[data-auto-dismiss="1"]').forEach((el) => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.3s ease';
            setTimeout(() => el.remove(), 320);
        });
    }, 5500);

    // Dynamic confirm dialog on forms/buttons with data-confirm
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (e) => {
            const msg = el.getAttribute('data-confirm') || 'Confirm?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Dynamic recipe ingredient rows
    const addBtn = document.querySelector('[data-add-ingredient]');
    const container = document.querySelector('[data-ingredients-list]');
    if (addBtn && container) {
        addBtn.addEventListener('click', () => {
            const tpl = document.querySelector('#ingredient-row-template');
            if (!tpl) return;
            container.appendChild(tpl.content.cloneNode(true));
        });
        container.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('[data-remove-ingredient]');
            if (removeBtn && container.querySelectorAll('.ingredient-row').length > 1) {
                removeBtn.closest('.ingredient-row').remove();
            }
        });
    }
});
