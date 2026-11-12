@php
    $owner = config('kelola.owner');
    $plans = config('kelola.plans');
    $baseMonthly = $plans[0]['price'] / $plans[0]['months'];
    $services = config('kelola.landing.services');
    $faq = config('kelola.landing.faq');

    $serviceIcons = [
        '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/>',
        '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        '<path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2Z"/><path d="M9 7h6"/><path d="M9 11h6"/><path d="M9 15h4"/>',
        '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/>',
        '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
    ];

    $facts = [
        ['label' => '6 modul pengelolaan', 'icon' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
        ['label' => '4 kanal pembayaran', 'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
        ['label' => 'Impor CSV/XLSX', 'icon' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/>'],
        ['label' => 'QR verifikasi bukti', 'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 20h1"/>'],
    ];
@endphp

<x-layout title="Kelola Kos — Cari kos">
    <div class="overflow-hidden">

        {{-- Hero --}}
        <section class="relative">
            <div class="landing-glow pointer-events-none absolute -top-40 right-0 -z-10 h-[30rem] w-[30rem] rounded-full blur-3xl" aria-hidden="true"></div>
            <div class="landing-grid pointer-events-none absolute inset-x-0 top-0 -z-10 h-[34rem]" aria-hidden="true"></div>

            <div class="mx-auto grid w-full max-w-6xl grid-cols-1 gap-12 px-5 pb-14 pt-10 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:gap-16 lg:px-8 lg:pb-24 lg:pt-16">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-2 rounded-full border border-[var(--line)] bg-[var(--panel)] px-3 py-1 text-xs font-semibold text-[var(--text-muted)]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[var(--accent-9)]" aria-hidden="true"></span>
                        Sistem pengelolaan kos
                    </span>

                    <h1 class="mt-5 text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">
                        Kelola kos tanpa
                        <span class="relative whitespace-nowrap">
                            buku catatan
                            <span class="absolute inset-x-0 -bottom-1 h-[3px] rounded-full bg-[var(--accent-9)]" aria-hidden="true"></span>
                        </span>
                    </h1>

                    <p class="mt-6 max-w-xl text-base leading-relaxed text-[var(--text-muted)] sm:text-lg">
                        Catat kamar, penghuni, tagihan, dan pembayaran dalam satu tempat. Mulai dari data kos Anda, lalu biarkan tagihan berjalan sendiri.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#paket" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[var(--accent-9)] px-5 py-3 text-sm font-semibold text-[var(--accent-contrast)] transition hover:bg-[var(--accent-10)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                            Lihat paket
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                        <a href="mailto:{{ $owner['email'] }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--panel)] px-5 py-3 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--panel-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                            Tanya lewat email
                        </a>
                    </div>

                    <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm text-[var(--text-muted)]">
                        @foreach (['Tagihan otomatis', 'Bukti bayar + QR', 'Data per kos terpisah'] as $point)
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-[var(--accent-11)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div data-hero-preview class="relative mx-auto w-full min-w-0 max-w-md lg:max-w-none">
                    <p class="mb-3 text-center text-xs font-medium uppercase tracking-[0.16em] text-[var(--text-faint)] lg:text-right">Contoh tampilan</p>

                    <div aria-hidden="true" class="relative">
                        <div class="glass overflow-hidden p-3">
                            <div class="flex items-center gap-1.5 px-2 pb-3 pt-1">
                                <span class="h-2 w-2 rounded-full bg-[var(--line)]"></span>
                                <span class="h-2 w-2 rounded-full bg-[var(--line)]"></span>
                                <span class="h-2 w-2 rounded-full bg-[var(--line)]"></span>
                                <span class="ml-2 text-[11px] font-medium text-[var(--text-faint)]">Dasbor pengelola</span>
                            </div>

                            <div class="rounded-xl border border-[var(--line)] bg-[var(--bg)] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-[11px] font-medium text-[var(--text-faint)]">Kos Melati</p>
                                        <p class="text-sm font-semibold">Ringkasan bulan ini</p>
                                    </div>
                                    <span class="rounded-full bg-[var(--accent-9)] px-2.5 py-1 text-[10px] font-semibold text-[var(--accent-contrast)]">Aktif</span>
                                </div>

                                <div class="mt-4 grid grid-cols-3 gap-2">
                                    <div class="rounded-lg border border-[var(--line)] bg-[var(--panel)] p-2.5">
                                        <p class="text-[10px] text-[var(--text-faint)]">Okupansi</p>
                                        <p class="mt-1 font-mono text-lg font-medium">86%</p>
                                    </div>
                                    <div class="rounded-lg border border-[var(--line)] bg-[var(--panel)] p-2.5">
                                        <p class="text-[10px] text-[var(--text-faint)]">Lunas</p>
                                        <p class="mt-1 font-mono text-lg font-medium">12,4 jt</p>
                                    </div>
                                    <div class="rounded-lg border border-[var(--line)] bg-[var(--panel)] p-2.5">
                                        <p class="text-[10px] text-[var(--text-faint)]">Kosong</p>
                                        <p class="mt-1 font-mono text-lg font-medium">7</p>
                                    </div>
                                </div>

                                <div class="mt-4 space-y-2">
                                    <div class="flex items-center justify-between rounded-lg border border-[var(--line)] bg-[var(--panel)] px-3 py-2">
                                        <div>
                                            <p class="text-[11px] font-medium">Kamar A-03 · Andi</p>
                                            <p class="text-[10px] text-[var(--text-faint)]">Sewa November</p>
                                        </div>
                                        <span class="rounded-full bg-[var(--accent-9)] px-2 py-0.5 text-[10px] font-semibold text-[var(--accent-contrast)]">Lunas</span>
                                    </div>
                                    <div class="flex items-center justify-between rounded-lg border border-[var(--line)] bg-[var(--panel)] px-3 py-2">
                                        <div>
                                            <p class="text-[11px] font-medium">Kamar B-01 · Sari</p>
                                            <p class="text-[10px] text-[var(--text-faint)]">Sewa November</p>
                                        </div>
                                        <span class="rounded-full border border-[var(--line)] px-2 py-0.5 text-[10px] font-semibold text-[var(--text-muted)]">Menunggu</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="absolute -bottom-5 -left-3 hidden items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-2 shadow-[var(--shadow)] sm:flex">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--accent-9)] text-[var(--accent-contrast)]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m20 6-11 11-5-5"/></svg>
                            </span>
                            <div>
                                <p class="text-[11px] font-semibold">Pembayaran diverifikasi</p>
                                <p class="text-[10px] text-[var(--text-faint)]">QR cocok · bukti tersimpan</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fakta produk --}}
        <section class="border-y border-[var(--line)] bg-[var(--panel)]">
            <div class="mx-auto grid w-full max-w-6xl grid-cols-2 gap-px overflow-hidden px-5 py-6 sm:px-6 lg:grid-cols-4 lg:px-8">
                @foreach ($facts as $fact)
                    <div class="flex min-w-0 items-center gap-3 px-2 py-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[var(--line)] bg-[var(--bg)] text-[var(--accent-11)]">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $fact['icon'] !!}</svg>
                        </span>
                        <span class="text-sm font-medium">{{ $fact['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Kos tersedia --}}
        <section id="kos" class="mx-auto w-full max-w-6xl scroll-mt-24 px-5 pt-16 sm:px-6 sm:pt-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Kos terbuka</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Kos yang membuka pintu</h2>
                <p class="mt-3 text-[15px] leading-relaxed text-[var(--text-muted)]">
                    Lihat jenis kos, rentang harga, dan kamar yang masih kosong. Hanya kos yang membuka diri yang muncul di sini.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($kosts as $kost)
                    @php
                        $min = $kost->rooms_min_price_monthly;
                        $max = $kost->rooms_max_price_monthly;
                    @endphp

                    <a href="{{ route('public.kosts.show', $kost) }}" class="group flex flex-col overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--panel)] shadow-[var(--shadow)] transition hover:-translate-y-0.5 hover:bg-[var(--panel-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                        <div class="landing-card-cover relative h-24 border-b border-[var(--line)]">
                            <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full border border-[var(--line)] bg-[var(--bg)] px-2.5 py-1 text-[11px] font-semibold">
                                {{ $kost->gender_policy->label() }}
                            </span>
                            <span class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-[var(--accent-9)] px-2.5 py-1 text-[11px] font-semibold text-[var(--accent-contrast)]">
                                {{ $kost->available_rooms_count }} kamar kosong
                            </span>
                            <svg class="absolute bottom-3 left-4 h-8 w-8 text-[var(--accent-11)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/></svg>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <h3 class="text-lg font-semibold">{{ $kost->name }}</h3>
                            <p class="mt-1 text-sm text-[var(--text-muted)]">{{ $kost->address }}</p>

                            <div class="mt-auto pt-5">
                                <p class="font-mono text-xl font-medium">
                                    @if ($min === null)
                                        <span class="text-sm text-[var(--text-muted)]">Belum ada kamar</span>
                                    @elseif ((int) $min === (int) $max)
                                        Rp{{ number_format($min, 0, ',', '.') }}
                                    @else
                                        Rp{{ number_format($min, 0, ',', '.') }} – Rp{{ number_format($max, 0, ',', '.') }}
                                    @endif
                                </p>
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="text-xs text-[var(--text-faint)]">per bulan</span>
                                    <span class="inline-flex items-center gap-1 text-sm font-semibold text-[var(--accent-11)]">
                                        Lihat kamar
                                        <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--panel)] p-8 sm:col-span-2 lg:col-span-3">
                        <div class="flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-[var(--text-faint)]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/></svg>
                            </span>
                            <div>
                                <p class="font-medium">Belum ada kos yang membuka halaman publik.</p>
                                <p class="mt-1 text-sm text-[var(--text-muted)]">Pemilik kos dapat membuka halaman publik dari dasbor pengelola.</p>
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Fitur --}}
        <section id="fitur" class="mx-auto w-full max-w-6xl scroll-mt-24 px-5 pt-16 sm:px-6 sm:pt-24 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Yang bisa dilakukan</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Jasa untuk pemilik kos</h2>
                <p class="mt-3 text-[15px] leading-relaxed text-[var(--text-muted)]">
                    Semua pekerjaan harian pengelolaan kos, dirapikan dalam satu aplikasi.
                </p>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $index => $service)
                    <article class="rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-5 transition hover:-translate-y-0.5 hover:bg-[var(--panel-hover)]">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--accent-9)] text-[var(--accent-contrast)]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $serviceIcons[$index] ?? '' !!}</svg>
                        </span>
                        <h3 class="mt-4 text-base font-semibold">{{ $service['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[var(--text-muted)]">{{ $service['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Paket --}}
        <section id="paket" class="mx-auto w-full max-w-6xl scroll-mt-24 px-5 pt-16 sm:px-6 sm:pt-24 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Harga transparan</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Paket langganan</h2>
                <p class="mt-3 text-[15px] leading-relaxed text-[var(--text-muted)]">
                    Pilih masa aktif yang paling sesuai. Harga sudah termasuk seluruh fitur.
                </p>
            </div>

            <div class="mt-6 inline-flex rounded-xl border border-[var(--line)] bg-[var(--panel)] p-1" role="group" aria-label="Tampilan harga">
                <button type="button" data-pricing-mode="total" aria-pressed="true" class="min-h-11 rounded-lg px-4 text-sm font-semibold">Total</button>
                <button type="button" data-pricing-mode="monthly" aria-pressed="false" class="min-h-11 rounded-lg px-4 text-sm font-semibold">Per bulan</button>
            </div>

            <div class="mt-8 grid grid-cols-1 items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    @php
                        $featured = (int) $plan['months'] === 12;
                        $monthly = (int) round($plan['price'] / $plan['months'], -3);
                        $savings = (int) ($baseMonthly * $plan['months'] - $plan['price']);
                    @endphp

                    <article @if ($featured) data-plan-featured @endif class="relative flex flex-col rounded-2xl border bg-[var(--panel)] p-6 {{ $featured ? 'border-[var(--accent-9)] shadow-[var(--shadow)] lg:-mt-3 lg:mb-3' : 'border-[var(--line)]' }}">
                        @if ($featured)
                            <span class="absolute -top-3 left-6 inline-flex items-center gap-1 rounded-full bg-[var(--accent-9)] px-2.5 py-1 text-[11px] font-semibold text-[var(--accent-contrast)]">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                                Paling hemat
                            </span>
                        @endif

                        <p class="text-sm font-semibold text-[var(--text-muted)]">{{ $plan['label'] }}</p>
                        <p class="mt-3 flex items-baseline gap-1 font-mono text-3xl font-medium tracking-tight">
                            <span data-plan-amount data-total="Rp{{ number_format($plan['price'], 0, ',', '.') }}" data-monthly="Rp{{ number_format($monthly, 0, ',', '.') }}">Rp{{ number_format($plan['price'], 0, ',', '.') }}</span>
                            <span data-plan-period class="text-sm font-normal text-[var(--text-muted)]" hidden>/bulan</span>
                        </p>
                        <p data-plan-sub data-total="≈ Rp{{ number_format($monthly, 0, ',', '.') }}/bulan" data-monthly="Total Rp{{ number_format($plan['price'], 0, ',', '.') }}" class="mt-1 text-sm text-[var(--text-muted)]">≈ Rp{{ number_format($monthly, 0, ',', '.') }}/bulan</p>

                        @if ($savings > 0)
                            <p class="mt-3 inline-flex w-fit items-center gap-1.5 rounded-full bg-[var(--accent-9)] px-2.5 py-1 text-[11px] font-semibold text-[var(--accent-contrast)]">
                                Hemat Rp{{ number_format($savings, 0, ',', '.') }}
                                <span class="font-normal opacity-80">vs 3 bulan berulang</span>
                            </p>
                        @endif

                        <p class="mt-2 text-sm leading-relaxed text-[var(--text-muted)]">{{ $plan['note'] }}</p>

                        <a href="{{ url('/pesan/'.$plan['months']) }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)] {{ $featured ? 'bg-[var(--accent-9)] text-[var(--accent-contrast)] hover:bg-[var(--accent-10)]' : 'border border-[var(--line)] bg-[var(--bg)] text-[var(--text)] hover:bg-[var(--panel-hover)]' }}">
                            Pesan {{ $plan['label'] }}
                        </a>
                    </article>
                @endforeach
            </div>

            <div class="mt-6 rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-5">
                <p class="text-sm font-semibold">Semua paket termasuk</p>
                <ul class="mt-4 grid grid-cols-1 gap-3 text-sm text-[var(--text-muted)] sm:grid-cols-2 lg:grid-cols-5">
                    @foreach (['Seluruh fitur', 'Satu kos per langganan', 'Tagihan otomatis', 'Bukti bayar + QR', 'Impor data'] as $item)
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-[var(--accent-11)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <ol class="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-4">
                @foreach (['Pilih paket', 'Bayar', 'Konfirmasi', 'Akun aktif'] as $index => $step)
                    <li class="flex items-center gap-3 rounded-xl border border-[var(--line)] bg-[var(--panel)] px-4 py-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--accent-9)] text-xs font-semibold text-[var(--accent-contrast)]">{{ $index + 1 }}</span>
                        <span class="text-sm font-medium">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="mx-auto w-full max-w-6xl scroll-mt-24 px-5 pt-16 sm:px-6 sm:pt-24 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Masih ragu?</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Pertanyaan yang sering diajukan</h2>
            </div>

            <div class="mt-8 grid max-w-3xl grid-cols-1 gap-3">
                @foreach ($faq as $item)
                    <details class="group rounded-xl border border-[var(--line)] bg-[var(--panel)] px-5 py-4 transition open:bg-[var(--panel-hover)]">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-[15px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                            {{ $item['question'] }}
                            <svg class="landing-faq-icon h-5 w-5 shrink-0 text-[var(--text-muted)] transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-[var(--text-muted)]">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- Kontak --}}
        <section id="kontak" class="mx-auto w-full max-w-6xl scroll-mt-24 px-5 pt-16 sm:px-6 sm:pt-24 lg:px-8">
            <div class="grid grid-cols-1 gap-6 rounded-2xl border border-[var(--line)] bg-[var(--panel)] p-6 sm:p-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--accent-11)]">Kontak</p>
                    <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Hubungi pemilik sistem</h2>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-[var(--text-muted)]">
                        Ada pertanyaan sebelum memesan? Hubungi langsung lewat kanal berikut.
                    </p>
                    <a href="mailto:{{ $owner['email'] }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[var(--accent-11)] hover:underline">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                        {{ $owner['email'] }}
                    </a>
                </div>

                <div class="flex flex-wrap gap-2 lg:justify-end">
                    <a href="https://wa.me/{{ $owner['whatsapp'] }}" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 py-2.5 text-sm font-semibold transition hover:bg-[var(--panel-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.4 15.16L2 22l4.96-1.6A9.9 9.9 0 1 0 12.04 2Zm0 1.8a8.1 8.1 0 1 1-4.13 15.06l-.3-.18-2.94.95.95-2.86-.19-.3A8.1 8.1 0 0 1 12.04 3.8Zm-3.1 3.7c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.68 2.7 4.08 3.68 2 .82 2.4.66 2.84.62.44-.04 1.42-.58 1.62-1.14.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28-.24-.12-1.42-.7-1.64-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.42-1.34-1.66-.14-.24-.02-.38.1-.5.1-.1.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.18-.46-.38-.4-.52-.4h-.46Z"/></svg>
                        WhatsApp
                    </a>
                    <a href="https://instagram.com/{{ $owner['instagram'] }}" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 py-2.5 text-sm font-semibold transition hover:bg-[var(--panel-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                        Instagram
                    </a>
                    <a href="https://facebook.com/{{ $owner['facebook'] }}" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 py-2.5 text-sm font-semibold transition hover:bg-[var(--panel-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent-9)]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 9V7.5c0-.7.3-1.1 1.2-1.1H17V3.1c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2V9H8v3.4h2.6V22H14v-9.6h2.7l.4-3.4H14Z"/></svg>
                        Facebook
                    </a>
                </div>
            </div>

            <footer class="mt-12 grid grid-cols-1 gap-8 border-t border-[var(--line)] py-8 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-base font-semibold">{{ $owner['name'] }}</p>
                    <p class="mt-2 max-w-xs text-sm leading-relaxed text-[var(--text-muted)]">{{ $owner['address'] }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--text-faint)]">Navigasi</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="#kos" class="text-[var(--text-muted)] hover:text-[var(--text)]">Kos tersedia</a></li>
                        <li><a href="#fitur" class="text-[var(--text-muted)] hover:text-[var(--text)]">Fitur</a></li>
                        <li><a href="#paket" class="text-[var(--text-muted)] hover:text-[var(--text)]">Paket</a></li>
                        <li><a href="#faq" class="text-[var(--text-muted)] hover:text-[var(--text)]">FAQ</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--text-faint)]">Kontak</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="mailto:{{ $owner['email'] }}" class="text-[var(--text-muted)] hover:text-[var(--text)]">{{ $owner['email'] }}</a></li>
                        <li><a href="https://wa.me/{{ $owner['whatsapp'] }}" rel="noopener" class="text-[var(--text-muted)] hover:text-[var(--text)]">WhatsApp</a></li>
                        <li><a href="https://instagram.com/{{ $owner['instagram'] }}" rel="noopener" class="text-[var(--text-muted)] hover:text-[var(--text)]">Instagram</a></li>
                        <li><a href="https://facebook.com/{{ $owner['facebook'] }}" rel="noopener" class="text-[var(--text-muted)] hover:text-[var(--text)]">Facebook</a></li>
                    </ul>
                </div>

                <p class="text-sm text-[var(--text-faint)] sm:col-span-2 lg:col-span-3">© {{ date('Y') }} {{ $owner['name'] }}. Semua hak dilindungi.</p>
            </footer>
        </section>
    </div>
</x-layout>
