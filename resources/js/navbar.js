const nav = document.querySelector('[data-nav]');
const indicator = nav?.querySelector('[data-nav-indicator]');

if (nav && indicator) {
    const links = Array.from(nav.querySelectorAll('.nav-link'));
    const activeLink = nav.querySelector('.nav-link.is-active');
    let hoveredLink = null;

    const place = (element, animate) => {
        if (!element) {
            indicator.classList.remove('is-visible', 'is-solid');
            activeLink?.classList.remove('is-solid');
            return;
        }

        const navRect = nav.getBoundingClientRect();
        const rect = element.getBoundingClientRect();
        const inset = 4;
        const height = 30;
        const isActive = element === activeLink;

        if (!animate) {
            indicator.style.transition = 'none';
        }

        indicator.style.width = `${Math.max(rect.width - inset * 2, 0)}px`;
        indicator.style.height = `${height}px`;
        indicator.style.transform = `translate(${rect.left - navRect.left + inset}px, ${rect.top - navRect.top + (rect.height - height) / 2}px)`;
        indicator.classList.add('is-visible');
        indicator.classList.toggle('is-solid', isActive);
        activeLink?.classList.toggle('is-solid', isActive);

        if (!animate) {
            requestAnimationFrame(() => {
                indicator.style.transition = '';
            });
        }
    };

    const showCurrent = (animate = true) => place(hoveredLink ?? activeLink, animate);

    place(activeLink, false);

    for (const link of links) {
        link.addEventListener('pointerenter', () => {
            hoveredLink = link;
            place(link, true);
        });

        link.addEventListener('focus', () => {
            hoveredLink = link;
            place(link, true);
        });
    }

    nav.addEventListener('pointerleave', () => {
        hoveredLink = null;
        showCurrent();
    });

    nav.addEventListener('focusout', (event) => {
        if (!nav.contains(event.relatedTarget)) {
            hoveredLink = null;
            showCurrent();
        }
    });

    window.addEventListener('resize', () => place(hoveredLink ?? activeLink, false), { passive: true });

    if (document.fonts?.ready) {
        document.fonts.ready.then(() => place(hoveredLink ?? activeLink, false));
    }
}
