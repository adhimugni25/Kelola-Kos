import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

for (const picker of document.querySelectorAll('[data-location-picker]')) {
    const latitude = picker.querySelector('[name="latitude"]');
    const longitude = picker.querySelector('[name="longitude"]');
    const status = picker.querySelector('[data-location-status]');
    const device = picker.querySelector('[data-location-device]');
    const map = L.map(picker.querySelector('[data-location-map]'), { scrollWheelZoom: false }).setView([-2.5, 118], 4);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
    }).addTo(map);
    let marker;
    const valid = (lat, lng) => Number.isFinite(lat) && Number.isFinite(lng) && lat >= -11.5 && lat <= 6.5 && lng >= 94.5 && lng <= 141.5;
    const setPoint = (lat, lng, center = false) => {
        if (!valid(lat, lng)) {
            status.textContent = 'Pilih lokasi di wilayah Indonesia atau periksa koordinat manual.';
            return;
        }
        latitude.value = lat.toFixed(7);
        longitude.value = lng.toFixed(7);
        if (!marker) {
            marker = L.marker([lat, lng], {
                draggable: true,
                title: 'Lokasi kos, geser untuk mengubah',
                icon: L.divIcon({
                    className: '',
                    html: '<span class="block h-6 w-6 rounded-full border-4 border-[var(--bg)] bg-[var(--accent-11)] shadow-[var(--shadow)]"></span>',
                    iconSize: [24, 24], iconAnchor: [12, 12],
                }),
            }).addTo(map);
            marker.on('dragend', () => {
                const point = marker.getLatLng();
                if (!valid(point.lat, point.lng)) {
                    marker.setLatLng([Number(latitude.value), Number(longitude.value)]);
                }
                setPoint(point.lat, point.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }
        if (center) map.setView([lat, lng], 16);
        status.textContent = 'Titik dipilih. Pastikan sesuai posisi kos, lalu simpan formulir.';
    };
    const sync = () => {
        if (latitude.value === '' || longitude.value === '' || !valid(Number(latitude.value), Number(longitude.value))) {
            if (marker) map.removeLayer(marker);
            marker = null;
            status.textContent = latitude.value === '' && longitude.value === ''
                ? 'Belum ada titik. Pilih lokasi atau isi kedua koordinat.'
                : 'Lengkapi kedua koordinat dengan lokasi di wilayah Indonesia.';
            return;
        }
        setPoint(Number(latitude.value), Number(longitude.value), true);
    };
    map.on('click', ({ latlng }) => setPoint(latlng.lat, latlng.lng));
    tiles.on('tileerror', () => { status.textContent = 'Gambar peta gagal dimuat. Koordinat manual tetap dapat digunakan.'; });
    latitude.addEventListener('change', sync);
    longitude.addEventListener('change', sync);
    picker.querySelector('[data-location-clear]').addEventListener('click', () => {
        latitude.value = '';
        longitude.value = '';
        if (marker) map.removeLayer(marker);
        marker = null;
        status.textContent = 'Titik dihapus. Simpan formulir untuk menyimpan perubahan.';
    });
    device.addEventListener('click', () => {
        if (!navigator.geolocation) {
            status.textContent = 'Lokasi perangkat tidak tersedia. Pilih titik di peta atau isi koordinat.';
            return;
        }
        device.disabled = true;
        status.textContent = 'Meminta izin lokasi perangkat…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            device.disabled = false;
            setPoint(coords.latitude, coords.longitude, true);
        }, () => {
            device.disabled = false;
            status.textContent = 'Lokasi tidak tersedia atau izin ditolak. Pilih titik di peta atau isi koordinat.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
    status.textContent = 'Pilih titik di peta atau isi koordinat secara manual.';
    sync();
}
