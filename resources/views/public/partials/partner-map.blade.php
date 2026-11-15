<section id="fitur" data-partner-map data-scroll-reveal class="mx-auto w-full max-w-none scroll-mt-24 px-3 pt-16 sm:px-4 sm:pt-24 lg:px-5">
    <div class="max-w-xl">
        <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">Lokasi mitra kos</h2>
        <p class="mt-4 max-w-[40rem] text-base leading-relaxed text-[var(--text-muted)]">Temukan mitra kos di Indonesia. Pilih titik untuk melihat detailnya.</p>
    </div>
    <div class="mt-6 rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-1 sm:p-2">
        <div data-partner-canvas class="relative aspect-[940/360] w-full" aria-label="Peta lokasi mitra di Indonesia">
            <svg data-partner-svg viewBox="30 30 940 360" class="h-full w-full" role="img" aria-label="Kepulauan Indonesia">
                <g data-partner-land fill="var(--accent-9)" fill-rule="evenodd" stroke="var(--accent-11)" stroke-width="0.4"></g>
            </svg>
        </div>
        <p data-partner-status role="status" class="sr-only">Memuat peta Indonesia. Daftar lokasi tetap tersedia di bawah.</p>
        <noscript><p class="mt-2 text-sm">Aktifkan JavaScript untuk melihat peta.</p></noscript>
    </div>
    @if ($partnerLocations->isEmpty())
        <p class="mt-5 text-sm text-[var(--text-muted)]">Belum ada lokasi mitra yang ditampilkan.</p>
    @else
        <div data-partner-detail class="mt-5 min-h-24 rounded-xl bg-[var(--panel-hover)] p-4" aria-live="polite">
            <p data-partner-name class="font-semibold">Pilih lokasi kos</p>
            <p data-partner-address class="mt-1 break-words text-sm text-[var(--text-muted)]">Gunakan titik peta atau daftar di bawah.</p>
            <a data-partner-link hidden class="mt-2 inline-flex min-h-11 cursor-pointer items-center font-semibold text-[var(--accent-11)] underline">Lihat kos</a>
        </div>
        <ul class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3" aria-label="Daftar lokasi mitra kos">
            @foreach ($partnerLocations as $location)
                <li class="min-w-0 rounded-xl border border-[var(--line)] p-3">
                    <a href="{{ $location['url'] }}" data-partner-entry="{{ $loop->index }}" class="inline-flex min-h-11 cursor-pointer items-center break-words font-semibold text-[var(--accent-11)] underline focus-visible:outline-2 focus-visible:outline-offset-2">{{ $location['name'] }}</a>
                    <p class="break-words text-sm text-[var(--text-muted)]">{{ $location['address'] }}</p>
                </li>
            @endforeach
        </ul>
    @endif
    <script type="application/json" data-partner-locations>@json($partnerLocations)</script>
</section>
