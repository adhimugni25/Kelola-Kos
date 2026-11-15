<x-layout :title="$kost->name . ' — Kelola Kos'">
    @php
        $occupancy = $kost->rooms_count > 0
            ? (int) round($kost->occupied_rooms_count / $kost->rooms_count * 100)
            : 0;
        $expiringSoon = $subscription && $subscription->ends_on->lte(today()->addDays(30));
        $availableRooms = max(0, $kost->rooms_count - $kost->occupied_rooms_count);
        $initials = collect(explode(' ', auth()->user()->name))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->implode('');
    @endphp

    <div class="page">
        <div class="dash-shell">
            @include('manage.partials.rail', ['kost' => $kost])
            <div class="rail-backdrop" data-rail-backdrop hidden></div>

            <div class="dash-main">
                <div class="dash-top">
                    <div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                            <span class="chip">{{ $kost->gender_policy->label() }}</span>
                            <span class="chip {{ $kost->is_public ? 'chip-paid' : '' }}">
                                {{ $kost->is_public ? 'Tampil publik' : 'Tidak tampil publik' }}
                            </span>
                        </div>
                        <h1 class="page-title">{{ $kost->name }}</h1>
                        <p class="page-subtitle">{{ $kost->address }}</p>
                    </div>
                    <div class="dash-actions">
                        <a href="{{ route('manage.kosts.edit', $kost) }}" class="icon-btn" title="Ubah data kos" aria-label="Ubah data kos">
                            <x-dash-icon name="edit" />
                        </a>
                        <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="icon-btn" title="Kelola kamar" aria-label="Kelola kamar">
                            <x-dash-icon name="room" />
                        </a>
                        <span class="dash-avatar" aria-hidden="true">{{ $initials }}</span>
                    </div>
                </div>

                @if (session('status'))
                    <p class="status">{{ session('status') }}</p>
                @endif

                <div class="dash-grid">
                    <section class="dash-hero" aria-labelledby="kost-hero-title">
                        <div class="dash-hero-content">
                            <div>
                                <p class="dash-eyebrow">Ringkasan kos</p>
                                <h2 class="dash-hero-title" id="kost-hero-title">
                                    @if ($kost->rooms_count === 0)
                                        Tambahkan kamar pertama untuk mulai menerima pesanan.
                                    @elseif ($occupancy === 100)
                                        Semua kamar terisi. Pertahankan kualitas layanan.
                                    @else
                                        {{ $kost->occupied_rooms_count }} dari {{ $kost->rooms_count }} kamar terisi.
                                    @endif
                                </h2>
                                <p class="dash-hero-text">
                                    @if ($kost->rooms_count === 0)
                                        Atur kamar beserta harga dan fasilitasnya. Setelah itu penghuni bisa memesan dari halaman publik.
                                    @elseif ($pendingPayments > 0)
                                        Ada {{ $pendingPayments }} bukti pembayaran yang menunggu tinjauan. Selesaikan agar tagihan penghuni bisa lunas.
                                    @elseif ($activeChannels === 0)
                                        Tambahkan kanal pembayaran agar penghuni bisa menyelesaikan pemesanan.
                                    @else
                                        Kos siap menerima pesanan. Bagikan halaman publik agar calon penghuni bisa melihat kamar yang tersedia.
                                    @endif
                                </p>
                                <div class="dash-hero-actions">
                                    <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="btn btn-primary">
                                        Kelola kamar
                                        <x-dash-icon name="arrow-right" :size="18" />
                                    </a>
                                    <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="btn btn-secondary">Tinjau pembayaran</a>
                                </div>
                            </div>

                            <div class="hero-metrics">
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Kamar</div>
                                    <div class="hero-metric-value">{{ $kost->rooms_count }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Terisi</div>
                                    <div class="hero-metric-value">{{ $kost->occupied_rooms_count }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Tagihan belum lunas</div>
                                    <div class="hero-metric-value">{{ $unpaidInvoices }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Menunggu tinjauan</div>
                                    <div class="hero-metric-value">{{ $pendingPayments }}</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="dash-side">
                        <section class="dash-card" aria-labelledby="occupancy-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="occupancy-title">Keterisian</h2>
                                    <p class="dash-card-note">{{ $availableRooms }} kamar masih kosong</p>
                                </div>
                                <x-dash-icon name="room" :size="18" />
                            </div>
                            <div class="donut" style="--value: {{ $occupancy }};" role="img" aria-label="{{ $occupancy }}% kamar terisi">
                                <div class="donut-center">
                                    <span class="donut-value">{{ $occupancy }}%</span>
                                    <span class="donut-label">terisi</span>
                                </div>
                            </div>
                            <p class="note" style="margin:0;text-align:center;">{{ $kost->occupied_rooms_count }} dari {{ $kost->rooms_count }} kamar terisi.</p>
                        </section>

                        <section class="dash-card" aria-labelledby="subscription-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="subscription-title">Langganan</h2>
                                    <p class="dash-card-note">Masa aktif kos</p>
                                </div>
                                @if ($expiringSoon)
                                    <span class="chip chip-danger">Segera berakhir</span>
                                @elseif (! $subscription && $latestSubscription)
                                    <span class="chip chip-danger">Langganan berakhir</span>
                                @elseif ($subscription)
                                    <span class="chip chip-paid">Aktif</span>
                                @endif
                            </div>

                            <div class="chart-value" style="font-size:24px;">
                                {{ $subscription?->ends_on->format('d/m/Y') ?? '—' }}
                            </div>
                            <p class="note" style="margin:6px 0 0;">
                                @if ($subscription)
                                    Aktif sampai {{ $subscription->ends_on->format('d/m/Y') }}.
                                @elseif ($latestSubscription)
                                    Langganan berakhir pada {{ $latestSubscription->ends_on->format('d/m/Y') }}. Hubungi pemilik sistem untuk perpanjangan.
                                @else
                                    Belum ada langganan aktif.
                                @endif
                            </p>
                        </section>
                    </div>
                </div>

                <div class="dash-bottom">
                    <section class="dash-card dash-table-card" aria-labelledby="recent-payments-title">
                        <div class="dash-card-head">
                            <div>
                                <h2 class="dash-card-title" id="recent-payments-title">Pembayaran terbaru</h2>
                                <p class="dash-card-note">Lima bukti pembayaran terakhir.</p>
                            </div>
                            <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="nav-link">Semua pembayaran</a>
                        </div>

                        @if ($recentPayments->isEmpty())
                            <div class="dash-empty">
                                <strong>Belum ada pembayaran</strong>
                                <div>Bukti pembayaran penghuni akan muncul di sini.</div>
                            </div>
                        @else
                            <div class="table-wrap">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Penghuni</th>
                                            <th>Periode</th>
                                            <th>Nominal</th>
                                            <th>Status</th>
                                            <th>Tanggal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentPayments as $payment)
                                            @php
                                                $paymentInitials = collect(explode(' ', (string) $payment->resident?->full_name))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($part) => mb_substr($part, 0, 1))
                                                    ->implode('');
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="identity">
                                                        <span class="identity-avatar" aria-hidden="true">{{ $paymentInitials ?: '—' }}</span>
                                                        <span class="identity-main">
                                                            <span class="identity-name">{{ $payment->resident?->full_name ?? 'Penghuni' }}</span>
                                                            <span class="identity-meta">{{ $payment->resident?->email }}</span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="mono">{{ $payment->invoice?->period ?? '—' }}</td>
                                                <td class="mono">Rp{{ number_format($payment->invoice?->total() ?? 0, 0, ',', '.') }}</td>
                                                <td>
                                                    <span class="chip {{ $payment->status->value === 'approved' ? 'chip-paid' : '' }} {{ $payment->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                                        {{ $payment->status->label() }}
                                                    </span>
                                                </td>
                                                <td class="note">{{ $payment->created_at->format('d/m/Y') }}</td>
                                                <td class="actions">
                                                    <a href="{{ route('manage.kosts.payments.show', [$kost, $payment]) }}" class="icon-btn" title="Lihat pembayaran" aria-label="Lihat pembayaran">
                                                        <x-dash-icon name="arrow-right" :size="18" />
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    <section class="dash-card" aria-labelledby="steps-title">
                        <div class="dash-card-head">
                            <div>
                                <h2 class="dash-card-title" id="steps-title">Langkah berikutnya</h2>
                                <p class="dash-card-note">Urutan agar kos siap menerima pesanan.</p>
                            </div>
                        </div>

                        <ul class="dash-list">
                            @if ($kost->rooms_count === 0)
                                <li class="dash-list-item">
                                    <span class="identity-main">
                                        <span class="identity-name">Tambahkan kamar pertama</span>
                                        <span class="identity-meta">Penghuni butuh kamar dengan harga.</span>
                                    </span>
                                    <a href="{{ route('manage.kosts.rooms.create', $kost) }}" class="btn btn-primary btn-sm">Tambah</a>
                                </li>
                            @endif

                            @if ($activeChannels === 0)
                                <li class="dash-list-item">
                                    <span class="identity-main">
                                        <span class="identity-name">Atur kanal pembayaran</span>
                                        <span class="identity-meta">Agar pemesanan bisa diselesaikan.</span>
                                    </span>
                                    <a href="{{ route('manage.kosts.channels.create', $kost) }}" class="btn btn-primary btn-sm">Atur</a>
                                </li>
                            @endif

                            @if ($pendingPayments > 0)
                                <li class="dash-list-item">
                                    <span class="identity-main">
                                        <span class="identity-name">Tinjau {{ $pendingPayments }} pembayaran</span>
                                        <span class="identity-meta">Bukti sudah dikirim penghuni.</span>
                                    </span>
                                    <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="btn btn-primary btn-sm">Tinjau</a>
                                </li>
                            @endif

                            @if ($kost->rooms_count > 0 && $activeChannels > 0 && $pendingPayments === 0)
                                <li class="dash-list-item">
                                    <span class="identity-main">
                                        <span class="identity-name">Kos siap menerima pesanan</span>
                                        <span class="identity-meta">
                                            {{ $kost->is_public ? 'Bagikan halaman publik kos.' : 'Aktifkan tampilan publik.' }}
                                        </span>
                                    </span>
                                    @if ($kost->is_public)
                                        <a href="{{ route('public.kosts.show', $kost) }}" class="btn btn-secondary btn-sm">Lihat</a>
                                    @else
                                        <a href="{{ route('manage.kosts.edit', $kost) }}" class="btn btn-secondary btn-sm">Aktifkan</a>
                                    @endif
                                </li>
                            @endif
                        </ul>
                    </section>
                </div>

                <div class="quick-tiles" style="margin-top:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                    <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="quick-tile">
                        <span class="quick-tile-icon"><x-dash-icon name="room" :size="18" /></span>
                        <span class="quick-tile-text">
                            <span class="quick-tile-title">Kamar</span>
                            <span class="quick-tile-note">{{ $availableRooms }} kamar kosong</span>
                        </span>
                    </a>
                    <a href="{{ route('manage.kosts.channels.index', $kost) }}" class="quick-tile">
                        <span class="quick-tile-icon"><x-dash-icon name="card" :size="18" /></span>
                        <span class="quick-tile-text">
                            <span class="quick-tile-title">Kanal bayar</span>
                            <span class="quick-tile-note">{{ $activeChannels }} kanal aktif</span>
                        </span>
                    </a>
                    <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="quick-tile">
                        <span class="quick-tile-icon"><x-dash-icon name="wallet" :size="18" /></span>
                        <span class="quick-tile-text">
                            <span class="quick-tile-title">Pembayaran</span>
                            <span class="quick-tile-note">{{ $pendingPayments }} menunggu tinjauan</span>
                        </span>
                    </a>
                    <a href="{{ route('manage.kosts.reports.index', $kost) }}" class="quick-tile">
                        <span class="quick-tile-icon"><x-dash-icon name="chart" :size="18" /></span>
                        <span class="quick-tile-text">
                            <span class="quick-tile-title">Laporan</span>
                            <span class="quick-tile-note">Pemasukan &amp; tunggakan</span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layout>
