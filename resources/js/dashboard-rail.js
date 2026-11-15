const rail = document.querySelector('[data-dashboard-rail]');
const toggle = document.querySelector('[data-rail-toggle]');
const closeButton = rail?.querySelector('[data-rail-close]');
const backdrop = document.querySelector('[data-rail-backdrop]');

if (rail && toggle) {
    const isMobile = window.matchMedia('(max-width: 599px)');

    const railBackdrop = backdrop ?? (() => {
        const element = document.createElement('div');
        element.className = 'rail-backdrop';
        element.dataset.railBackdrop = '';
        element.hidden = true;
        document.body.append(element);

        return element;
    })();

    function setOpen(isOpen, { restoreFocus = false } = {}) {
        rail.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('rail-open', isOpen && isMobile.matches);
        railBackdrop.hidden = !isOpen || !isMobile.matches;
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');

        if (isOpen && isMobile.matches) {
            rail.focus();
        } else if (!isOpen && restoreFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', () => {
        setOpen(!rail.classList.contains('is-open'));
    });

    closeButton?.addEventListener('click', () => setOpen(false, { restoreFocus: true }));
    railBackdrop.addEventListener('click', () => setOpen(false, { restoreFocus: true }));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && rail.classList.contains('is-open')) {
            setOpen(false, { restoreFocus: true });
        }
    });

    isMobile.addEventListener('change', () => setOpen(false));
}
