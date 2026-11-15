<x-layout title="Ringkasan Sistem — Kelola Kos">
    @php
        $initials = collect(explode(' ', auth()->user()->name))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->implode('');
    @endphp

    <div class="page">
        <div class="dash-shell">
            @include('admin.partials.rail')
            <div class="rail-backdrop" data-rail-backdrop hidden></div>

            <div class="dash-main">
                <div class="dash-top">
                    <div>
                        <h1 class="page-title">Ringkasan sistem</h1>
                        <p class="page-subtitle">{{ now()->locale('id')->translatedFormat('l, j F Y') }} · pantau pesanan dan langganan.</p>
                    </div>
                    <div class="dash-actions">
                        <a href="{{ route('admin.orders.index', ['status' => 'submitted']) }}" class="icon-btn" title="Pesanan menunggu konfirmasi" aria-label="Pesanan menunggu konfirmasi">
                            <x-dash-icon name="bell" />
                        </a>
                        <a href="{{ route('admin.managers.create') }}" class="icon-btn" title="Buat akun pengelola" aria-label="Buat akun pengelola">
                            <x-dash-icon name="plus" />
                        </a>
                        <span class="dash-avatar" aria-hidden="true">{{ $initials }}</span>
                    </div>
                </div>

                @if (session('status'))
                    <p class="status">{{ session('status') }}</p>
                @endif

                <div class="dash-grid">
                    <section class="dash-hero" aria-labelledby="admin-hero-title">
                        <div class="dash-hero-content">
                            <div>
                                <p class="dash-eyebrow">Ringkasan hari ini</p>
                                <h2 class="dash-hero-title" id="admin-hero-title">
                                    @if ($counts['submittedOrders'] > 0)
                                        {{ $counts['submittedOrders'] }} pesanan menunggu konfirmasi.
                                    @else
                                        Semua pesanan sudah ditinjau.
                                    @endif
                                </h2>
                                <p class="dash-hero-text">
                                    @if ($counts['submittedOrders'] > 0)
                                        Bukti pembayaran sudah masuk. Konfirmasi pesanan untuk membuat kos dan mengaktifkan langganan.
                                    @else
                                        Tidak ada antrean pesanan. Kamu bisa memeriksa masa aktif kos atau menambah akun pengelola.
                                    @endif
                                </p>
                                <div class="dash-hero-actions">
                                    <a href="{{ route('admin.orders.index', ['status' => 'submitted']) }}" class="btn btn-primary">
                                        Tinjau pesanan
                                        <x-dash-icon name="arrow-right" :size="18" />
                                    </a>
                                    <a href="{{ route('admin.kosts.index') }}" class="btn btn-secondary">Kelola kos</a>
                                </div>
                            </div>

                            <div class="hero-metrics">
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Pesanan menunggu konfirmasi</div>
                                    <div class="hero-metric-value">{{ $counts['submittedOrders'] }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Kos terdaftar</div>
                                    <div class="hero-metric-value">{{ $counts['kosts'] }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Akun pengelola</div>
                                    <div class="hero-metric-value">{{ $counts['managers'] }}</div>
                                </div>
                                <div class="hero-metric">
                                    <div class="hero-metric-label">Perlu perhatian</div>
                                    <div class="hero-metric-value">{{ $counts['attention'] }}</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="dash-side">
                        <section class="dash-card" aria-labelledby="orders-chart-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="orders-chart-title">Pesanan 7 hari</h2>
                                    <p class="dash-card-note">Pesanan yang masuk</p>
                                </div>
                                <x-dash-icon name="chart" :size="18" />
                            </div>
                            <div class="chart-value">{{ $ordersThisWeek }}<small>pesanan</small></div>
                            <svg class="sparkline" viewBox="0 0 100 36" preserveAspectRatio="none" role="img" aria-label="Tren pesanan tujuh hari terakhir">
                                <line class="sparkline-grid" x1="0" y1="32" x2="100" y2="32" />
                                <line class="sparkline-grid" x1="0" y1="19" x2="100" y2="19" />
                                <line class="sparkline-grid" x1="0" y1="6" x2="100" y2="6" />
                                <polygon class="sparkline-area" points="0,36 {{ $trendPoints }} 100,36" />
                                <polyline class="sparkline-line" points="{{ $trendPoints }}" />
                            </svg>
                            <div class="chart-axis">
                                <span>7 hari lalu</span>
                                <span>Hari ini</span>
                            </div>
                        </section>

                        <section class="dash-card" aria-labelledby="subscription-health-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="subscription-health-title">Kesehatan langganan</h2>
                                    <p class="dash-card-note">Kos dengan langganan aman</p>
                                </div>
                                <x-dash-icon name="check" :size="18" />
                            </div>
                            <div class="donut" style="--value: {{ $subscriptionHealth }};" role="img" aria-label="{{ $subscriptionHealth }}% langganan kos aman">
                                <div class="donut-center">
                                    <span class="donut-value">{{ $subscriptionHealth }}%</span>
                                    <span class="donut-label">aman</span>
                                </div>
                            </div>
                            <p class="note" style="margin:0;text-align:center;">
                                {{ max(0, $counts['kosts'] - $counts['attention']) }} dari {{ $counts['kosts'] }} kos aktif.
                            </p>
                        </section>
                    </div>
                </div>

                <div class="dash-bottom">
                    <section class="dash-card dash-table-card" aria-labelledby="recent-orders-title">
                        <div class="dash-card-head">
                            <div>
                                <h2 class="dash-card-title" id="recent-orders-title">Pesanan terbaru</h2>
                                <p class="dash-card-note">Lima pesanan terakhir yang masuk.</p>
                            </div>
                            <a href="{{ route('admin.orders.index') }}" class="nav-link">Semua pesanan</a>
                        </div>

                        @if ($recentOrders->isEmpty())
                            <div class="dash-empty">
                                <strong>Belum ada pesanan</strong>
                                <div>Pesanan paket dari pemilik kos akan muncul di sini.</div>
                            </div>
                        @else
                            <div class="table-wrap">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Pemesan</th>
                                            <th>Paket</th>
                                            <th>Kanal</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentOrders as $order)
                                            @php
                                                $orderInitials = collect(explode(' ', $order->full_name))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($part) => mb_substr($part, 0, 1))
                                                    ->implode('');
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="identity">
                                                        <span class="identity-avatar" aria-hidden="true">{{ $orderInitials }}</span>
                                                        <span class="identity-main">
                                                            <span class="identity-name">{{ $order->full_name }}</span>
                                                            <span class="identity-meta mono">{{ $order->code }}</span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>{{ $order->plan_label }}</div>
                                                    <div class="note">Rp{{ number_format($order->amount, 0, ',', '.') }}</div>
                                                </td>
                                                <td class="note">{{ $order->paymentChannel?->label ?? $order->method ?? '—' }}</td>
                                                <td>
                                                    <span class="chip {{ $order->status->value === 'approved' ? 'chip-paid' : '' }} {{ $order->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                                        {{ $order->status->label() }}
                                                    </span>
                                                </td>
                                                <td class="actions">
                                                    <a href="{{ route('admin.orders.show', $order) }}" class="icon-btn" title="Lihat pesanan {{ $order->code }}" aria-label="Lihat pesanan {{ $order->code }}">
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

                    <div style="display:grid;gap:16px;">
                        <section class="dash-card" aria-labelledby="attention-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="attention-title">Perlu perhatian</h2>
                                    <p class="dash-card-note">Langganan kos yang bermasalah.</p>
                                </div>
                                <a href="{{ route('admin.kosts.index') }}" class="nav-link">Lihat</a>
                            </div>

                            @if ($expiringSubscriptions->isEmpty() && $withoutSubscription->isEmpty())
                                <div class="dash-empty" style="padding:4px 0;">
                                    <strong>Semua kos aman</strong>
                                    <div>Tidak ada langganan yang perlu ditindaklanjuti.</div>
                                </div>
                            @else
                                <ul class="dash-list">
                                    @foreach ($expiringSubscriptions as $subscription)
                                        <li class="dash-list-item">
                                            <span class="identity-main">
                                                <span class="identity-name">{{ $subscription->kost->name }}</span>
                                                <span class="identity-meta">Aktif sampai {{ $subscription->ends_on->format('d/m/Y') }}</span>
                                            </span>
                                            <span class="chip chip-danger">Segera berakhir</span>
                                        </li>
                                    @endforeach

                                    @foreach ($withoutSubscription as $kost)
                                        <li class="dash-list-item">
                                            <span class="identity-main">
                                                <span class="identity-name">{{ $kost->name }}</span>
                                                <span class="identity-meta">Belum ada langganan aktif</span>
                                            </span>
                                            <span class="chip chip-danger">Belum aktif</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>

                        <section class="dash-card" aria-labelledby="quick-actions-title">
                            <div class="dash-card-head">
                                <div>
                                    <h2 class="dash-card-title" id="quick-actions-title">Aksi cepat</h2>
                                    <p class="dash-card-note">Tugas yang sering dibuka.</p>
                                </div>
                            </div>

                            <div class="quick-tiles">
                                <a href="{{ route('admin.kosts.index') }}" class="quick-tile">
                                    <span class="quick-tile-icon"><x-dash-icon name="building" :size="18" /></span>
                                    <span class="quick-tile-text">
                                        <span class="quick-tile-title">Kos &amp; langganan</span>
                                        <span class="quick-tile-note">Masa aktif</span>
                                    </span>
                                </a>
                                <a href="{{ route('admin.managers.index') }}" class="quick-tile">
                                    <span class="quick-tile-icon"><x-dash-icon name="users" :size="18" /></span>
                                    <span class="quick-tile-text">
                                        <span class="quick-tile-title">Akun pengelola</span>
                                        <span class="quick-tile-note">Akses kos</span>
                                    </span>
                                </a>
                                <a href="{{ route('admin.channels.index') }}" class="quick-tile">
                                    <span class="quick-tile-icon"><x-dash-icon name="card" :size="18" /></span>
                                    <span class="quick-tile-text">
                                        <span class="quick-tile-title">Kanal bayar</span>
                                        <span class="quick-tile-note">Platform</span>
                                    </span>
                                </a>
                                <a href="{{ route('admin.orders.index') }}" class="quick-tile">
                                    <span class="quick-tile-icon"><x-dash-icon name="orders" :size="18" /></span>
                                    <span class="quick-tile-text">
                                        <span class="quick-tile-title">Pesanan</span>
                                        <span class="quick-tile-note">Semua status</span>
                                    </span>
                                </a>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
