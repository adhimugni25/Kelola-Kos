import geometry from '../data/indonesia.geo.json';
import { project, polygonPath } from './map-projection.js';

const root = document.querySelector('[data-partner-map]');
if (root) {
    const land = root.querySelector('[data-partner-land]');
    for (const polygon of geometry.coordinates) {
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', polygonPath(polygon));
        land.append(path);
    }
    const locations = JSON.parse(root.querySelector('[data-partner-locations]').textContent);
    const buttons = [];
    const show = (index) => {
        const location = locations[index];
        root.querySelector('[data-partner-name]').textContent = location.name;
        root.querySelector('[data-partner-address]').textContent = location.address;
        const link = root.querySelector('[data-partner-link]');
        link.href = location.url;
        link.hidden = false;
        buttons.forEach((button, current) => button.setAttribute('aria-pressed', String(current === index)));
    };
    locations.forEach((location, index) => {
        const [x, y] = project([location.longitude, location.latitude]);
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', location.name);
        button.setAttribute('aria-pressed', 'false');
        button.className = 'group absolute flex h-11 w-11 -translate-x-1/2 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--text)]';
        button.style.left = `${((x - 30) / 940) * 100}%`;
        button.style.top = `${((y - 30) / 360) * 100}%`;
        const dot = document.createElement('span');
        dot.className = 'h-3 w-3 rounded-full border-2 border-[var(--bg)] bg-[var(--text)] ring-1 ring-[var(--text)] group-hover:scale-125 group-hover:bg-[var(--accent-11)] group-focus-visible:scale-125 group-focus-visible:bg-[var(--accent-11)] group-aria-pressed:scale-125 group-aria-pressed:bg-[var(--accent-11)]';
        button.append(dot);
        button.addEventListener('click', () => show(index));
        button.addEventListener('mouseenter', () => show(index));
        button.addEventListener('focus', () => show(index));
        buttons.push(button);
        root.querySelector('[data-partner-canvas]').append(button);
    });
    root.querySelectorAll('[data-partner-entry]').forEach((entry) => {
        entry.addEventListener('focus', () => show(Number(entry.dataset.partnerEntry)));
        entry.addEventListener('mouseenter', () => show(Number(entry.dataset.partnerEntry)));
    });
    root.querySelector('[data-partner-status]').textContent = locations.length ? 'Pilih titik atau nama kos. Semua lokasi juga tersedia dalam daftar.' : 'Peta Indonesia. Lokasi akan tampil setelah pengelola melengkapi titik kos publik dengan langganan aktif.';
}
