import './landing-demo';
import './navbar';
import './dashboard-rail';
import './qr-scanner';

if (document.querySelector('[data-partner-map]')) {
    import('./partner-map').catch(() => {
        document.querySelector('[data-partner-status]').textContent = 'Peta gagal dimuat. Gunakan daftar kos di bawah untuk membuka lokasi mitra.';
    });
}

if (document.querySelector('[data-location-picker]')) {
    import('./kost-location-picker').catch(() => {
        document.querySelectorAll('[data-location-status]').forEach((status) => {
            status.textContent = 'Peta gagal dimuat. Silakan isi koordinat secara manual.';
        });
    });
}

const root = document.documentElement;

const themeButtons = document.querySelectorAll('[data-theme-toggle]');

function syncThemeButtons() {
    const dark = root.classList.contains('dark');

    for (const button of themeButtons) {
        button.setAttribute('aria-checked', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'Mode terang' : 'Mode gelap');
    }
}

syncThemeButtons();

for (const button of themeButtons) {
    button.addEventListener('click', () => {
        const dark = root.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
        syncThemeButtons();
    });
}

const paymentTabs = document.querySelectorAll('[data-payment-tab]');
const paymentPanels = document.querySelectorAll('[data-payment-panel]');

function activatePaymentTab(type, moveFocus = false) {
    for (const tab of paymentTabs) {
        const selected = tab.dataset.paymentTab === type;
        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        tab.tabIndex = selected ? 0 : -1;

        if (selected && moveFocus) {
            tab.focus();
        }
    }

    for (const panel of paymentPanels) {
        const active = panel.dataset.paymentPanel === type;
        panel.hidden = !active;

        for (const input of panel.querySelectorAll('[data-payment-choice]')) {
            input.required = active;
        }
    }
}

for (const tab of paymentTabs) {
    tab.addEventListener('click', () => activatePaymentTab(tab.dataset.paymentTab));
    tab.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) {
            return;
        }

        event.preventDefault();
        const tabs = [...paymentTabs];
        const currentIndex = tabs.indexOf(tab);
        const nextIndex = event.key === 'Home'
            ? 0
            : event.key === 'End'
                ? tabs.length - 1
                : (currentIndex + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
        activatePaymentTab(tabs[nextIndex].dataset.paymentTab, true);
    });
}

const activePaymentTab = [...paymentTabs].find((tab) => tab.getAttribute('aria-selected') === 'true');

if (activePaymentTab) {
    activatePaymentTab(activePaymentTab.dataset.paymentTab);
}

const serviceInputs = document.querySelectorAll('[data-service-price]');
const serviceTotal = document.querySelector('[data-service-total]');
const monthlyTotal = document.querySelector('[data-monthly-total]');

function formatRupiah(amount) {
    return `Rp${new Intl.NumberFormat('id-ID').format(amount)}`;
}

function updateServiceEstimate() {
    if (!serviceInputs.length || !monthlyTotal) {
        return;
    }

    const servicesAmount = [...serviceInputs]
        .filter((input) => input.checked)
        .reduce((sum, input) => sum + Number(input.dataset.servicePrice), 0);
    const roomAmount = Number(monthlyTotal.dataset.roomPrice);

    serviceTotal.textContent = `${formatRupiah(servicesAmount)} / bln`;
    monthlyTotal.textContent = formatRupiah(roomAmount + servicesAmount);
}

for (const input of serviceInputs) {
    input.addEventListener('change', updateServiceEstimate);
}

const durationInput = document.querySelector('[data-duration-months]');
const durationTotal = document.querySelector('[data-duration-total]');
const endDate = document.querySelector('[data-end-date]');

function updateDurationEstimate() {
    if (!durationInput) {
        return;
    }

    const months = Number(durationInput.value);
    const today = new Date();
    const date = new Date(today.getFullYear(), today.getMonth(), today.getDate());
    const targetDay = date.getDate();

    date.setDate(1);
    date.setMonth(date.getMonth() + months);
    date.setDate(Math.min(targetDay, new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate()));
    date.setDate(date.getDate() - 1);

    if (endDate) {
        endDate.textContent = new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(date);
    }

    if (durationTotal) {
        const monthlyAmount = Number(durationTotal.dataset.monthlyTotal);
        durationTotal.textContent = formatRupiah(monthlyAmount * months);
        durationTotal.closest('.booking-cost-duration-total').querySelector('span:first-child').textContent = `Durasi sewa (${months} bulan)`;
    }
}

durationInput?.addEventListener('change', updateDurationEstimate);

const descriptionToggle = document.querySelector('[data-description-toggle]');
const kostDescription = document.querySelector('[data-kost-description]');

if (descriptionToggle && kostDescription) {
    kostDescription.classList.add('is-collapsed');
    descriptionToggle.addEventListener('click', () => {
        const isExpanded = descriptionToggle.getAttribute('aria-expanded') === 'true';
        descriptionToggle.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        kostDescription.classList.toggle('is-collapsed', isExpanded);
        descriptionToggle.textContent = isExpanded ? 'Lihat selengkapnya' : 'Tampilkan lebih sedikit';
    });
}

for (const card of document.querySelectorAll('[data-channel-card]')) {
    const radio = card.querySelector('[data-payment-choice]');
    radio?.addEventListener('change', () => {
        for (const sibling of card.parentElement.querySelectorAll('[data-channel-card]')) {
            sibling.classList.toggle('is-selected', sibling === card && radio.checked);
        }
    });
}
