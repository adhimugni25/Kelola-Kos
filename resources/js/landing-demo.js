function initScrollReveal() {
    const sections = document.querySelectorAll('[data-scroll-reveal]');

    if (!sections.length) {
        return;
    }

    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (motionPreference.matches || !('IntersectionObserver' in window)) {
        sections.forEach((section) => section.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries, activeObserver) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                activeObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

    sections.forEach((section) => observer.observe(section));
}

function initPlanSelect() {
    const group = document.querySelector('[data-plan-options]');

    if (!group) {
        return;
    }

    const cards = Array.from(group.querySelectorAll('[data-plan-card]'));
    const options = cards.map((card) => card.querySelector('[data-plan-option]')).filter(Boolean);

    if (!cards.length || options.length !== cards.length) {
        return;
    }

    const select = (option, focus = false) => {
        const selectedCard = option.closest('[data-plan-card]');

        cards.forEach((card) => {
            const selected = card === selectedCard;
            const item = card.querySelector('[data-plan-option]');
            const label = card.querySelector('[data-plan-label]')?.textContent.trim() ?? '';
            const status = card.querySelector('[data-plan-selection-status]');
            const cta = card.querySelector('[data-plan-cta]');
            item.setAttribute('aria-checked', String(selected));
            item.tabIndex = selected ? 0 : -1;
            card.classList.toggle('is-selected', selected);
            status?.toggleAttribute('hidden', !selected);
            if (cta) {
                cta.textContent = selected ? `Lanjutkan dengan paket ${label}` : `Pesan ${label}`;
            }
        });

        if (focus) {
            option.focus();
        }
    };

    cards.forEach((card) => {
        card.addEventListener('click', (event) => {
            if (!event.target.closest('[data-plan-cta]')) {
                select(card.querySelector('[data-plan-option]'));
            }
        });
    });

    options.forEach((option, index) => {
        option.addEventListener('click', () => select(option));

        option.addEventListener('keydown', (event) => {
            let target = null;

            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                target = options[(index + 1) % options.length];
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                target = options[(index - 1 + options.length) % options.length];
            } else if (event.key === 'Home') {
                target = options[0];
            } else if (event.key === 'End') {
                target = options[options.length - 1];
            } else if (event.key === ' ') {
                event.preventDefault();
                select(option, true);
                return;
            }

            if (target) {
                event.preventDefault();
                select(target, true);
            }
        });
    });

    const initialCard = cards.find((card) => card.classList.contains('is-selected')) ?? cards[0];
    select(initialCard.querySelector('[data-plan-option]'));
}

initScrollReveal();
initPlanSelect();
