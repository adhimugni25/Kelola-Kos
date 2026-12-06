<x-layout title="Beranda Penghuni — Kelola Kos">
    <div class="page">
        <div class="page-head">
            <div>
                <h1 class="page-title">Halo, {{ auth()->user()->name }}</h1>
                <p class="page-subtitle">Sewa, tagihan, dan langganan pribadimu dalam satu tempat.</p>
            </div>
            <div class="head-actions">
                <a href="{{ route('home') }}" class="btn btn-secondary">Cari kos</a>
            </div>
        </div>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        @forelse ($profiles as $profile)
            @php
                $activeLease = $profile->leases->first(fn ($lease) => $lease->status->value === 'active')
                    ?? $profile->leases->first();
                $unpaidInvoices = $profile->invoices->reject(fn ($invoice) => $invoice->isPaid());
                $unpaidTotal = $unpaidInvoices->sum(fn ($invoice) => $invoice->total());
                $activeSubscriptions = $profile->subscriptions->whereNull('end_month');
            @endphp

            <div class="page-head" style="margin-bottom:16px;">
                <div>
                    <h2 style="font-size:22px;font-weight:600;letter-spacing:-0.01em;margin:0 0 4px;">{{ $profile->kost->name }}</h2>
                    <p class="note" style="margin:0;">{{ $profile->kost->address }}</p>
                </div>
                <div class="head-actions">
                    <a href="{{ route('public.kosts.show', $profile->kost) }}" class="btn btn-secondary btn-sm">Lihat halaman kos</a>
                </div>
            </div>

            <div class="grid-cards resident-dashboard-summary">
                <div class="glass stat">
                    <div class="stat-label">Kamar</div>
                    @if ($activeLease)
                        <div class="stat-value" style="font-size:22px;">{{ $activeLease->room->code }}</div>
                        <div class="stat-note">
                            {{ $activeLease->status->label() }} ·
                            {{ $activeLease->start_date->format('d/m/Y') }} – {{ $activeLease->end_date->format('d/m/Y') }}
                        </div>
                    @else
                        <div class="stat-value" style="font-size:22px;">—</div>
                        <div class="stat-note">Belum ada sewa. Pesan kamar untuk mulai.</div>
                    @endif
                </div>

                <div class="glass stat {{ $unpaidTotal > 0 ? 'stat-danger' : '' }}">
                    <div class="stat-label">Tagihan belum lunas</div>
                    <div class="stat-value" style="font-size:22px;">Rp{{ number_format($unpaidTotal, 0, ',', '.') }}</div>
                    <div class="stat-note">
                        {{ $unpaidInvoices->count() }} tagihan perlu diselesaikan.
                    </div>
                </div>

                <div class="glass stat">
                    <div class="stat-label">Layanan aktif</div>
                    <div class="stat-value">{{ $activeSubscriptions->count() }}</div>
                    <div class="stat-note">Langganan pribadi yang sedang berjalan.</div>
                </div>
            </div>

            <section class="glass panel resident-dashboard-invoices" aria-labelledby="invoices-title-{{ $profile->id }}">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title" id="invoices-title-{{ $profile->id }}">Tagihan</h3>
                        <p class="panel-subtitle">Tagihan terbaru dan status pembayarannya.</p>
                    </div>
                    <a href="{{ route('resident.invoices.index') }}" class="nav-link">Semua tagihan</a>
                </div>

                @if ($profile->invoices->isEmpty())
                    <div class="empty">
                        <strong>Belum ada tagihan</strong>
                        Tagihan pertama dibuat setelah pemesanan kamar dikonfirmasi.
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Periode</th>
                                    <th>Jatuh tempo</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($profile->invoices->take(5) as $invoice)
                                    <tr>
                                        <td class="mono">{{ $invoice->period }}</td>
                                        <td class="note">{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="mono">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</td>
                                        <td>
                                            <span class="chip {{ $invoice->isPaid() ? 'chip-paid' : '' }} {{ $invoice->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                                {{ $invoice->status->label() }}
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <a href="{{ route('resident.invoices.show', $invoice) }}" class="btn {{ $invoice->isPaid() ? 'btn-secondary' : 'btn-primary' }} btn-sm">
                                                {{ $invoice->isPaid() ? 'Buka' : 'Bayar' }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="glass panel resident-dashboard-leases" aria-labelledby="leases-title-{{ $profile->id }}">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title" id="leases-title-{{ $profile->id }}">Sewa</h3>
                        <p class="panel-subtitle">Kamar dan periode sewa yang tercatat.</p>
                    </div>
                    <a href="{{ route('public.kosts.show', $profile->kost) }}#rooms" class="nav-link">Pesan kamar</a>
                </div>

                @if ($profile->leases->isEmpty())
                    <div class="empty">
                        <strong>Belum ada sewa</strong>
                        Pilih kamar yang tersedia untuk memulai sewa pertamamu.
                        <div style="margin-top:10px;">
                            <a href="{{ route('public.kosts.show', $profile->kost) }}#rooms" class="btn btn-primary btn-sm">Pesan kamar</a>
                        </div>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kamar</th>
                                    <th>Periode</th>
                                    <th>Durasi</th>
                                    <th>Bayar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($profile->leases as $lease)
                                    <tr>
                                        <td class="mono">{{ $lease->room->code }}</td>
                                        <td class="note">
                                            {{ $lease->start_date->format('d/m/Y') }} – {{ $lease->end_date->format('d/m/Y') }}
                                        </td>
                                        <td>{{ $lease->duration_months }} bulan</td>
                                        <td>{{ $lease->pay_mode->value === 'upfront' ? 'Sekaligus' : 'Per bulan' }}</td>
                                        <td>
                                            <span class="chip {{ $lease->status->value === 'active' ? 'chip-paid' : '' }}">
                                                {{ $lease->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="glass panel" aria-labelledby="subscriptions-title-{{ $profile->id }}">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title" id="subscriptions-title-{{ $profile->id }}">Langganan pribadi</h3>
                        <p class="panel-subtitle">Layanan tambahan bulanan untuk kamarmu.</p>
                    </div>
                </div>

                @if ($profile->subscriptions->isEmpty())
                    <div class="empty">
                        <strong>Belum ada langganan</strong>
                        Layanan yang tersedia bisa dimulai dari daftar di bawah.
                    </div>
                @else
                    <ul class="list">
                        @foreach ($profile->subscriptions as $subscription)
                            <li class="list-row">
                                <div class="list-main">
                                    <span class="list-title">{{ $subscription->service->name }}</span>
                                    <span class="list-note">
                                        Mulai {{ $subscription->start_month->format('m/Y') }}
                                        @if ($subscription->end_month)
                                            · berhenti mulai {{ $subscription->end_month->format('m/Y') }}
                                        @else
                                            · aktif
                                        @endif
                                    </span>
                                </div>

                                @if ($subscription->end_month === null)
                                    <form method="POST" action="{{ route('resident.subscriptions.stop', $subscription) }}">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-secondary btn-sm">Berhenti bulan depan</button>
                                    </form>
                                @else
                                    <span class="chip">Akan berhenti</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @php
                    $availableServices = $services[$profile->kost_id] ?? collect();
                @endphp

                @if ($availableServices->isNotEmpty())
                    <div class="section-head">
                        <h4 class="section-title">Tambah langganan</h4>
                    </div>

                    <ul class="list">
                        @foreach ($availableServices as $service)
                            @php
                                $current = $profile->subscriptions
                                    ->where('personal_service_id', $service->id)
                                    ->whereNull('end_month')
                                    ->isNotEmpty();
                                $bookedNext = $profile->subscriptions
                                    ->where('personal_service_id', $service->id)
                                    ->contains(fn ($sub) => $sub->start_month->isSameMonth($nextMonth));
                            @endphp

                            <li class="list-row">
                                <div class="list-main">
                                    <span class="list-title">{{ $service->name }}</span>
                                    <span class="list-note">Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / orang / bulan</span>
                                </div>

                                @if ($current)
                                    <span class="chip chip-paid">Aktif</span>
                                @elseif ($bookedNext)
                                    <span class="note">Dipesan untuk bulan depan</span>
                                @else
                                    <form method="POST" action="{{ route('resident.subscriptions.store') }}">
                                        @csrf
                                        <input type="hidden" name="personal_service_id" value="{{ $service->id }}">
                                        <button type="submit" class="btn btn-secondary btn-sm">Mulai bulan depan</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <p class="note" style="margin:12px 0 0;">Mulai dan berhenti berlaku bulan depan, bukan mengubah bulan yang sedang berjalan.</p>
                @endif
            </section>
        @empty
            <div class="glass panel">
                <div class="empty" style="padding:4px 0;">
                    <strong>Belum terhubung ke kos</strong>
                    Pilih kos yang membuka halaman publik, lalu pesan kamar pertamamu.
                    <div style="margin-top:12px;">
                        <a href="{{ route('home') }}" class="btn btn-primary">Cari kos</a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</x-layout>
