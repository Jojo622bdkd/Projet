/**
 * NutriTunsi - Lightweight Shared UI & Motion Interactions
 * Respects prefers-reduced-motion and preserves all PHP/PDO CRUD behaviors.
 */
document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Navigation progress bar (created once, lightweight)
    let progressBar = null;
    if (!prefersReducedMotion) {
        progressBar = document.createElement('div');
        progressBar.className = 'nt-progress-bar';
        progressBar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(progressBar);
    }

    const startProgress = () => {
        if (!progressBar) return;
        progressBar.classList.add('is-active');
        progressBar.style.transform = 'scaleX(0.68)';
    };

    const resetProgress = () => {
        document.body.classList.remove('nt-leaving');
        if (progressBar) {
            progressBar.classList.remove('is-active');
            progressBar.style.transform = 'scaleX(0)';
        }
        document.querySelectorAll('.btn.is-loading').forEach((b) => {
            b.classList.remove('is-loading');
            b.removeAttribute('aria-busy');
        });
    };

    // Ensure clean state when returning via browser Back/Forward cache
    window.addEventListener('pageshow', resetProgress);

    // Sticky navbar scroll shadow + subtle scroll progress line
    const navbar = document.querySelector('.navbar');
    let scrollLine = null;
    if (navbar) {
        if (!prefersReducedMotion) {
            scrollLine = document.createElement('div');
            scrollLine.className = 'nt-scroll-line';
            scrollLine.setAttribute('aria-hidden', 'true');
            navbar.appendChild(scrollLine);
        }

        let ticking = false;
        const updateNavbar = () => {
            const y = window.scrollY;
            navbar.classList.toggle('scrolled', y > 12);
            if (scrollLine) {
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                const progress = docHeight > 0 ? Math.min(Math.max(y / docHeight, 0), 1) : 0;
                scrollLine.style.transform = `scaleX(${progress.toFixed(4)})`;
            }
            ticking = false;
        };
        updateNavbar();
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(updateNavbar);
                ticking = true;
            }
        }, { passive: true });
    }

    // Mobile navigation toggle
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navLinks = document.querySelector('[data-nav-links]');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = navLinks.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });
        document.addEventListener('click', (e) => {
            if (navLinks.classList.contains('open') && !navLinks.contains(e.target) && !navToggle.contains(e.target)) {
                navLinks.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
        navLinks.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            });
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

    // Subtle scroll reveal for cards, sections, tables, and forms
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const revealSelector = [
            '.card',
            '.stat-card',
            '.benefit-card',
            '.module-card',
            '.step-card',
            '.cta-banner',
            '.profile-header-card',
            '.table-wrap',
            '.form-card',
            '.empty-state',
        ].join(', ');

        const targets = document.querySelectorAll(revealSelector);
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });

        targets.forEach((el, idx) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.94) {
                el.classList.add('is-visible');
            } else {
                el.classList.add('reveal');
                el.style.transitionDelay = `${Math.min((idx % 4) * 55, 165)}ms`;
                observer.observe(el);
            }
        });

        // Subtle integer counter animation for stat values
        const statValues = document.querySelectorAll('.stat-value');
        if (statValues.length) {
            const counterObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    obs.unobserve(el);
                    const raw = el.textContent.trim();
                    if (!/^\d{1,6}$/.test(raw)) return;
                    const end = parseInt(raw, 10);
                    if (end <= 1) return;
                    const duration = 620;
                    const start = performance.now();
                    const step = (now) => {
                        const t = Math.min((now - start) / duration, 1);
                        const eased = 1 - Math.pow(1 - t, 3);
                        el.textContent = String(Math.round(end * eased));
                        if (t < 1) {
                            requestAnimationFrame(step);
                        } else {
                            el.textContent = raw;
                        }
                    };
                    requestAnimationFrame(step);
                });
            }, { threshold: 0.35 });
            statValues.forEach((el) => counterObserver.observe(el));
        }
    }

    // Smooth dismissible alerts
    const dismissAlert = (el) => {
        if (!el || el.classList.contains('is-leaving')) return;
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), prefersReducedMotion ? 0 : 260);
    };

    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => dismissAlert(btn.closest('.alert')));
    });

    setTimeout(() => {
        document.querySelectorAll('.alert[data-auto-dismiss="1"]').forEach(dismissAlert);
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

    // Subtle loading feedback on form submissions (only if not prevented)
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented || form.target === '_blank') return;
            const submitBtn = e.submitter && e.submitter.classList?.contains('btn')
                ? e.submitter
                : form.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn && !submitBtn.disabled && !submitBtn.hasAttribute('data-no-loading')) {
                submitBtn.classList.add('is-loading');
                submitBtn.setAttribute('aria-busy', 'true');
            }
            startProgress();
        });
    });

    // Gentle page transition progress on internal link clicks
    if (!prefersReducedMotion) {
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            if (
                e.defaultPrevented ||
                e.button !== 0 ||
                e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ||
                link.target === '_blank' ||
                link.hasAttribute('download')
            ) {
                return;
            }
            const href = link.getAttribute('href') || '';
            if (href === '' || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }
            try {
                const url = new URL(link.href, window.location.href);
                if (url.origin !== window.location.origin) return;
                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
                startProgress();
            } catch {
                // Ignore malformed URLs
            }
        });
    }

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
