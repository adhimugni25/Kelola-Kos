import './landing-demo';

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
