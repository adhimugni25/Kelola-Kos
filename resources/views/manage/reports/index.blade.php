<x-layout :title="'Laporan ' . $kost->name">
    <div class="page">
        <h1 class="page-title">Laporan</h1>
        <p class="page-subtitle">Rekap okupansi dan tagihan {{ $kost->name }}. Data kos lain tidak ikut.</p>

        @include('manage.partials.nav', ['kost' => $kost])

        <div class="glass" style="padding: 16px 20px; margin-bottom: 20px;">
            <form method="GET" action="{{ route('manage.kosts.reports.index', $kost) }}"
                style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                <div class="field" style="margin:0;">
                    <label class="label" for="period">Periode tagihan</label>
                    <input class="input mono" id="period" name="period" type="month" value="{{ $period }}" required>
                </div>
                <button type="submit" class="btn btn-secondary">Tampilkan</button>
                <a href="{{ route('manage.kosts.reports.export', ['kost' => $kost, 'period' => $period]) }}"
                    class="btn btn-primary">Ekspor CSV</a>
            </form>
        </div>

        <h2 style="font-size:18px;margin:0 0 10px;">Okupansi kamar</h2>

        <div class="grid-cards" style="margin-bottom: 24px;">
            <div class="glass stat">
                <div class="stat-label">Total kamar</div>
                <div class="stat-value">{{ $occupancy['total'] }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Terisi</div>
                <div class="stat-value">{{ $occupancy['occupied'] }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Kosong</div>
                <div class="stat-value">{{ $occupancy['available'] }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Dipesan</div>
                <div class="stat-value">{{ $occupancy['booked'] }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Okupansi</div>
                <div class="stat-value">{{ $occupancy['rate'] }}%</div>
            </div>
        </div>

        <h2 style="font-size:18px;margin:0 0 10px;">Rekap tagihan {{ $period }}</h2>

        <div class="glass" style="padding: 8px 0; overflow-x:auto; margin-bottom: 24px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Jumlah tagihan</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary as $entry)
                        <tr>
                            <td>{{ $entry['label'] }}</td>
                            <td class="mono">{{ $entry['count'] }}</td>
                            <td class="mono">Rp{{ number_format($entry['total'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 style="font-size:18px;margin:0 0 10px;">Daftar tagihan</h2>

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Penghuni</th>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="mono">{{ $invoice->period }}</td>
                            <td>{{ $invoice->resident->full_name }}</td>
                            <td>
                                <span class="chip {{ $invoice->isPaid() ? 'chip-paid' : '' }} {{ $invoice->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                    {{ $invoice->status->label() }}
                                </span>
                            </td>
                            <td class="mono">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="note" style="padding:20px;">Tidak ada tagihan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
