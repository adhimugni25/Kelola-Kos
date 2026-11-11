<x-layout title="Beranda Penghuni — Kelola Kos">
    <div class="page">
        <h1 class="page-title">Halo, {{ auth()->user()->name }}</h1>
        <p class="page-subtitle">Sewa, kamar, dan langganan pribadimu.</p>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        @forelse ($profiles as $profile)
            <section class="glass" style="padding: 20px; margin-bottom: 20px;">
                <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
                    <div>
                        <h2 style="font-size:20px;margin:0;">{{ $profile->kost->name }}</h2>
                        <p class="note" style="margin:4px 0 0;">{{ $profile->kost->address }}</p>
                    </div>
                    <a href="{{ route('public.kosts.show', $profile->kost) }}" class="nav-link">Lihat halaman kos</a>
                </div>

                <h3 style="font-size:16px;margin:18px 0 8px;">Sewa</h3>

                @if ($profile->leases->isEmpty())
                    <p class="note" style="margin:0;">Belum ada sewa. <a href="{{ route('resident.book.identity', $profile->kost) }}">Pesan kamar</a>.</p>
                @else
                    <div style="overflow-x:auto;">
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

                <h3 style="font-size:16px;margin:18px 0 8px;">Tagihan</h3>

                @if ($profile->invoices->isEmpty())
                    <p class="note" style="margin:0;">Belum ada tagihan.</p>
                @else
                    <div style="overflow-x:auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Periode</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($profile->invoices as $invoice)
                                    <tr>
                                        <td class="mono">{{ $invoice->period }}</td>
                                        <td class="mono">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</td>
                                        <td>
                                            <span class="chip {{ $invoice->isPaid() ? 'chip-paid' : '' }} {{ $invoice->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                                {{ $invoice->status->label() }}
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <a href="{{ route('resident.invoices.show', $invoice) }}" class="nav-link">
                                                {{ $invoice->isPaid() ? 'Buka' : 'Bayar' }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <h3 style="font-size:16px;margin:18px 0 8px;">Langganan pribadi</h3>

                @if ($profile->subscriptions->isEmpty())
                    <p class="note" style="margin:0 0 10px;">Belum ada langganan.</p>
                @else
                    @foreach ($profile->subscriptions as $subscription)
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;border-top:1px solid var(--line);padding:10px 0;">
                            <div>
                                <span style="font-weight:600;">{{ $subscription->service->name }}</span>
                                <span class="note">
                                    · mulai {{ $subscription->start_month->format('m/Y') }}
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
                                    <button type="submit" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;">
                                        Berhenti bulan depan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                @endif

                @php
                    $availableServices = $services[$profile->kost_id] ?? collect();
                @endphp

                @if ($availableServices->isNotEmpty())
                    <h3 style="font-size:16px;margin:18px 0 8px;">Tambah langganan</h3>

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

                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;padding:6px 0;">
                            <div>
                                <span style="font-weight:600;">{{ $service->name }}</span>
                                <span class="note">· Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / orang / bulan</span>
                            </div>

                            @if ($current)
                                <span class="chip chip-paid">Aktif</span>
                            @elseif ($bookedNext)
                                <span class="note">Dipesan untuk bulan depan</span>
                            @else
                                <form method="POST" action="{{ route('resident.subscriptions.store') }}">
                                    @csrf
                                    <input type="hidden" name="personal_service_id" value="{{ $service->id }}">
                                    <button type="submit" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;">
                                        Mulai bulan depan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach

                    <p class="note" style="margin:8px 0 0;">Mulai dan berhenti berlaku bulan depan, bukan mengubah bulan yang sedang berjalan.</p>
                @endif
            </section>
        @empty
            <div class="glass" style="padding: 24px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Belum terhubung ke kos</h2>
                <p class="note" style="margin:0 0 12px;">Pilih kos yang membuka halaman publik, lalu pesan kamar pertamamu.</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Cari kos</a>
            </div>
        @endforelse
    </div>
</x-layout>
