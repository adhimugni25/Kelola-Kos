function initPricing() {
    const buttons = document.querySelectorAll('[data-pricing-mode]');
    const amounts = document.querySelectorAll('[data-plan-amount]');
    const subs = document.querySelectorAll('[data-plan-sub]');
    const periods = document.querySelectorAll('[data-plan-period]');

    if (!buttons.length) {
        return;
    }

    const apply = (mode) => {
        buttons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.pricingMode === mode));
        });

        amounts.forEach((el) => {
            el.textContent = el.dataset[mode];
        });

        subs.forEach((el) => {
            el.textContent = el.dataset[mode];
        });

        periods.forEach((el) => {
            el.hidden = mode !== 'monthly';
        });
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => apply(button.dataset.pricingMode));
    });
}

function initChart() {
    const bars = document.querySelectorAll('[data-chart-bar]');
    const older = document.querySelectorAll('[data-chart-older]');
    const ranges = document.querySelectorAll('[data-chart-range]');
    const detail = document.querySelector('[data-chart-detail]');

    if (!bars.length) {
        return;
    }

    const showDetail = (bar) => {
        if (!detail) {
            return;
        }

        detail.textContent = `${bar.dataset.month} · lunas ${bar.dataset.paid} · belum ${bar.dataset.unpaid}`;
    };

    bars.forEach((bar) => {
        bar.addEventListener('click', () => showDetail(bar));
        bar.addEventListener('focus', () => showDetail(bar));
    });

    ranges.forEach((button) => {
        button.addEventListener('click', () => {
            const range = Number(button.dataset.chartRange);

            older.forEach((bar) => {
                bar.hidden = range === 6;
            });

            ranges.forEach((el) => {
                el.setAttribute('aria-pressed', String(el === button));
            });
        });
    });
}

function initRooms() {
    const chips = document.querySelectorAll('[data-room-chip]');
    const detail = document.querySelector('[data-room-detail]');

    if (!chips.length) {
        return;
    }

    const select = (chip) => {
        chips.forEach((el) => {
            el.setAttribute('aria-pressed', String(el === chip));
        });

        if (detail) {
            detail.textContent = `${chip.dataset.room} · ${chip.dataset.name} · ${chip.dataset.status}`;
        }
    };

    chips.forEach((chip) => {
        chip.addEventListener('click', () => select(chip));
        chip.addEventListener('focus', () => select(chip));
    });
}

function initBill() {
    const button = document.querySelector('[data-bill-add]');
    const row = document.querySelector('[data-bill-new]');

    if (!button || !row) {
        return;
    }

    button.addEventListener('click', () => {
        row.hidden = false;
        button.disabled = true;
        button.textContent = 'Sudah dibuat';
    });
}

function initReceipt() {
    const verify = document.querySelector('[data-receipt-verify]');
    const reset = document.querySelector('[data-receipt-reset]');
    const stamp = document.querySelector('[data-receipt-stamp]');

    if (!verify || !reset || !stamp) {
        return;
    }

    verify.addEventListener('click', () => {
        stamp.hidden = false;
        verify.hidden = true;
        reset.hidden = false;
    });

    reset.addEventListener('click', () => {
        stamp.hidden = true;
        verify.hidden = false;
        reset.hidden = true;
    });
}

function initImport() {
    const button = document.querySelector('[data-import-run]');
    const progress = document.querySelector('[data-import-progress]');
    const result = document.querySelector('[data-import-result]');

    if (!button || !progress || !result) {
        return;
    }

    const finish = () => {
        result.hidden = false;
        button.textContent = 'Selesai';
    };

    button.addEventListener('click', () => {
        button.disabled = true;
        progress.style.width = '100%';

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            finish();

            return;
        }

        window.setTimeout(finish, 900);
    });
}

initPricing();
initChart();
initRooms();
initBill();
initReceipt();
initImport();
