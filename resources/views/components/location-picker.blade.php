@props(['latitude' => null, 'longitude' => null])
<fieldset data-location-picker class="mb-6 min-w-0 space-y-3">
    <legend class="text-base font-semibold">Titik lokasi kos</legend>
    <p class="text-sm text-[var(--text-muted)]">Klik peta atau geser penanda ke posisi kos. Periksa kembali sebelum menyimpan: lokasi kos publik dengan langganan aktif akan ditampilkan di beranda.</p>
    <div data-location-map class="relative z-0 h-72 w-full overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--panel-hover)]" aria-label="Peta pemilihan lokasi kos"></div>
    <p class="text-xs text-[var(--text-muted)]">Peta oleh <a href="https://www.openstreetmap.org/copyright" class="underline">© OpenStreetMap contributors</a>. Koordinat juga dapat diisi manual jika peta tidak tersedia.</p>
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="label" for="latitude">Lintang (latitude)</label>
            <input class="input" type="number" step="any" min="-11.5" max="6.5" id="latitude" name="latitude" value="{{ old('latitude', $latitude) }}">
            @error('latitude') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="longitude">Bujur (longitude)</label>
            <input class="input" type="number" step="any" min="94.5" max="141.5" id="longitude" name="longitude" value="{{ old('longitude', $longitude) }}">
            @error('longitude') <p class="error">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <button type="button" data-location-device class="btn btn-secondary cursor-pointer">Gunakan lokasi saya</button>
        <button type="button" data-location-clear class="btn btn-secondary cursor-pointer">Hapus titik</button>
    </div>
    <p data-location-status role="status" class="text-sm text-[var(--text-muted)]">Memuat peta. Koordinat manual tetap dapat digunakan.</p>
</fieldset>
