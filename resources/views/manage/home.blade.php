<x-layout title="Kelola Kos">
    <div class="page">
        @if ($kosts->isEmpty())
            <div class="page-head">
                <div>
                    <h1 class="page-title">Tambah kos pertama</h1>
                    <p class="page-subtitle">Kos ini akan terhubung ke akunmu. Data kamar dan tagihan hanya bisa dibuka olehmu.</p>
                </div>
            </div>

            @if ($errors->any())
                <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
            @endif

            <div class="glass panel" style="max-width: 640px;">
                <form method="POST" action="{{ route('manage.kosts.store') }}">
                    @csrf

                    <div class="field">
                        <label class="label" for="name">Nama kos</label>
                        <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="address">Alamat</label>
                        <textarea class="input @error('address') is-invalid @enderror" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                        @error('address') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <x-location-picker />

                    <div class="field">
                        <label class="label" for="gender_policy">Jenis kos</label>
                        <select class="input" id="gender_policy" name="gender_policy">
                            <option value="female" @selected(old('gender_policy') === 'female')>Khusus putri</option>
                            <option value="male" @selected(old('gender_policy') === 'male')>Khusus putra</option>
                            <option value="mixed" @selected(old('gender_policy', 'mixed') === 'mixed')>Campur</option>
                        </select>
                        @error('gender_policy') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <label class="note" style="display:flex;gap:8px;align-items:center;margin-bottom:16px;">
                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public'))>
                        Tampilkan di halaman publik
                    </label>

                    <button type="submit" class="btn btn-primary">Buat kos</button>
                </form>
            </div>
        @else
            @php
                $totalRooms = $kosts->sum('rooms_count');
                $totalOccupied = $kosts->sum('occupied_rooms_count');
                $occupancy = $totalRooms > 0 ? (int) round($totalOccupied / $totalRooms * 100) : 0;
                $activeSubscriptions = $kosts->filter(fn ($kost) => $kost->currentSubscription() !== null)->count();
                $attentionKosts = $kosts->filter(function ($kost) {
                    $subscription = $kost->currentSubscription();

                    return $subscription === null || $subscription->ends_on->lte(today()->addDays(30));
                });
                $initials = collect(explode(' ', auth()->user()->name))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_substr($part, 0, 1))
                    ->implode('');
                $firstKost = $kosts->first();
            @endphp

            <div class="dash-shell">
                @include('manage.partials.rail', ['kosts' => $kosts])
                <div class="rail-backdrop" data-rail-backdrop hidden></div>

                <div class="dash-main">
                    <div class="dash-top">
                        <div>
                            <h1 class="page-title">Dasbor pengelola</h1>
                            <p class="page-subtitle">{{ now()->locale('id')->translatedFormat('l, j F Y') }} · semua kos dalam satu tampilan.</p>
                        </div>
                        <div class="dash-actions">
                            <a href="{{ route('manage.dashboard') }}" class="icon-btn" title="Muat ulang daftar" aria-label="Muat ulang daftar">
                                <x-dash-icon name="upload" />
                            </a>
                            <span class="dash-avatar" aria-hidden="true">{{ $initials }}</span>
                        </div>
                    </div>

                    @if (session('status'))
                        <p class="status">{{ session('status') }}</p>
                    @endif

                    <div class="dash-grid manager-dashboard-grid" data-dashboard-composition="manager">
                        <section class="dash-hero" aria-labelledby="manager-hero-title">
                            <div class="dash-hero-content">
                                <div>
                                    <p class="dash-eyebrow">Portofolio kos</p>
                                    <h2 class="dash-hero-title" id="manager-hero-title">
                                        {{ $kosts->count() }} kos, {{ $totalOccupied }} dari {{ $totalRooms }} kamar terisi.
                                    </h2>
                                    <p class="dash-hero-text">
                                        Pantau keterisian, tagihan, dan langganan tiap kos. Buka salah satu kos untuk mengelola kamar dan pembayarannya.
                                    </p>
                                    <div class="dash-hero-actions">
                                        <a href="{{ route('manage.kosts.show', $firstKost) }}" class="btn btn-primary">
                                            Buka {{ $firstKost->name }}
                                            <x-dash-icon name="arrow-right" :size="18" />
                                        </a>
                                        <a href="{{ route('manage.dashboard') }}" class="btn btn-secondary">Muat ulang</a>
                                    </div>
                                </div>

                                <div class="hero-metrics">
                                    <div class="hero-metric">
                                        <div class="hero-metric-label">Kos dikelola</div>
                                        <div class="hero-metric-value">{{ $kosts->count() }}</div>
                                    </div>
                                    <div class="hero-metric">
                                        <div class="hero-metric-label">Total kamar</div>
                                        <div class="hero-metric-value">{{ $totalRooms }}</div>
                                    </div>
                                    <div class="hero-metric">
                                        <div class="hero-metric-label">Kamar terisi</div>
                                        <div class="hero-metric-value">{{ $totalOccupied }}</div>
                                    </div>
                                    <div class="hero-metric">
                                        <div class="hero-metric-label">Langganan aktif</div>
                                        <div class="hero-metric-value">{{ $activeSubscriptions }}</div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <div class="dash-side manager-dashboard-side">
                            <section class="dash-card" aria-labelledby="manager-occupancy-title">
                                <div class="dash-card-head">
                                    <div>
                                        <h2 class="dash-card-title" id="manager-occupancy-title">Keterisian</h2>
                                        <p class="dash-card-note">Gabungan semua kos</p>
                                    </div>
                                    <x-dash-icon name="room" :size="18" />
                                </div>
                                <div class="donut" style="--value: {{ $occupancy }};" role="img" aria-label="{{ $occupancy }}% kamar terisi">
                                    <div class="donut-center">
                                        <span class="donut-value">{{ $occupancy }}%</span>
                                        <span class="donut-label">terisi</span>
                                    </div>
                                </div>
                                <p class="note" style="margin:0;text-align:center;">{{ $totalOccupied }} dari {{ $totalRooms }} kamar terisi.</p>
                            </section>

                            <section class="dash-card" aria-labelledby="manager-attention-title">
                                <div class="dash-card-head">
                                    <div>
                                        <h2 class="dash-card-title" id="manager-attention-title">Perlu perhatian</h2>
                                        <p class="dash-card-note">Langganan yang segera berakhir.</p>
                                    </div>
                                    <x-dash-icon name="alert" :size="18" />
                                </div>

                                @if ($attentionKosts->isEmpty())
                                    <div class="dash-empty" style="padding:4px 0;">
                                        <strong>Semua kos aman</strong>
                                        <div>Langganan semua kos masih aktif.</div>
                                    </div>
                                @else
                                    <ul class="dash-list">
                                        @foreach ($attentionKosts as $kost)
                                            @php
                                                $subscription = $kost->currentSubscription();
                                            @endphp
                                            <li class="dash-list-item">
                                                <span class="identity-main">
                                                    <span class="identity-name">{{ $kost->name }}</span>
                                                    <span class="identity-meta">
                                                        {{ $subscription ? 'Aktif sampai '.$subscription->ends_on->format('d/m/Y') : 'Belum ada langganan aktif' }}
                                                    </span>
                                                </span>
                                                <span class="chip chip-danger">{{ $subscription ? 'Segera berakhir' : 'Belum aktif' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>
                        </div>
                    </div>

                    <section class="dash-card dash-table-card" aria-labelledby="kost-list-title">
                        <div class="dash-card-head">
                            <div>
                                <h2 class="dash-card-title" id="kost-list-title">Daftar kos</h2>
                                <p class="dash-card-note">Ringkasan kamar dan langganan tiap kos.</p>
                            </div>
                            <a href="{{ route('manage.dashboard') }}" class="nav-link">Muat ulang</a>
                        </div>

                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kos</th>
                                        <th>Kamar</th>
                                        <th>Terisi</th>
                                        <th>Langganan</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($kosts as $kost)
                                        @php
                                            $subscription = $kost->currentSubscription();
                                            $kostInitials = collect(explode(' ', $kost->name))
                                                ->filter()
                                                ->take(2)
                                                ->map(fn ($part) => mb_substr($part, 0, 1))
                                                ->implode('');
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="identity">
                                                    <span class="identity-avatar" aria-hidden="true">{{ $kostInitials }}</span>
                                                    <span class="identity-main">
                                                        <span class="identity-name">{{ $kost->name }}</span>
                                                        <span class="identity-meta">{{ $kost->address }}</span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="mono">{{ $kost->rooms_count }}</td>
                                            <td class="mono">{{ $kost->occupied_rooms_count }}</td>
                                            <td class="note">
                                                {{ $subscription ? 'Aktif sampai '.$subscription->ends_on->format('d/m/Y') : 'Belum ada langganan' }}
                                            </td>
                                            <td>
                                                @if ($subscription && $subscription->ends_on->lte(today()->addDays(30)))
                                                    <span class="chip chip-danger">Segera berakhir</span>
                                                @elseif ($subscription)
                                                    <span class="chip chip-paid">Aktif</span>
                                                @else
                                                    <span class="chip chip-danger">Belum aktif</span>
                                                @endif
                                            </td>
                                            <td class="actions">
                                                <a href="{{ route('manage.kosts.show', $kost) }}" class="btn btn-secondary btn-sm">Buka</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="quick-tiles" style="margin-top:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                        @foreach ($kosts as $kost)
                            <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="quick-tile">
                                <span class="quick-tile-icon"><x-dash-icon name="room" :size="18" /></span>
                                <span class="quick-tile-text">
                                    <span class="quick-tile-title">Kamar {{ $kost->name }}</span>
                                    <span class="quick-tile-note">{{ $kost->rooms_count }} kamar · {{ $kost->occupied_rooms_count }} terisi</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layout>
