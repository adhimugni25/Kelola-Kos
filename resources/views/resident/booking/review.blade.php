<x-layout :title="'Tinjau pesanan — ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 4, 'room' => $room])

        <section class="glass booking-panel booking-review-panel" aria-labelledby="review-title">
            <h2 class="booking-panel-title" id="review-title">Periksa data pemesanan</h2>
            <div class="booking-review-row"><span>Kamar</span><strong>{{ $room->code }}</strong></div>
            <div class="booking-review-row"><span>Nama penghuni</span><strong>{{ $identity['full_name'] }}</strong></div>
            <div class="booking-review-row"><span>Telepon</span><strong>{{ $identity['phone'] }}</strong></div>
            <div class="booking-review-row"><span>Email tagihan</span><strong>{{ $identity['email'] }}</strong></div>

            @foreach ($fields as $field)
                @php $value = $identity['fields'][$field->id] ?? null; @endphp
                @if ($value)
                    <div class="booking-review-row">
                        <span>{{ $field->label }}</span>
                        <strong>{{ $field->type->value === 'file' ? 'Berkas terlampir' : $value }}</strong>
                    </div>
                @endif
            @endforeach
        </section>

        <section class="glass booking-panel" aria-labelledby="services-review-title">
            <h2 class="booking-panel-title" id="services-review-title">Layanan tambahan</h2>
            @forelse ($services as $service)
                <div class="booking-cost-row">
                    <span>{{ $service->name }}</span>
                    <span class="mono">Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / bulan</span>
                </div>
            @empty
                <p class="note" style="margin:0;">Tidak ada layanan pribadi.</p>
            @endforelse
        </section>

        <section class="glass booking-cost-panel" aria-labelledby="duration-review-title">
            <h2 class="booking-cost-title" id="duration-review-title">Jadwal dan estimasi biaya</h2>
            <div class="booking-review-row"><span>Mulai sewa</span><strong>{{ $startDate->translatedFormat('d F Y') }}</strong></div>
            <div class="booking-review-row"><span>Selesai sewa</span><strong>{{ $endDate->translatedFormat('d F Y') }}</strong></div>
            <div class="booking-review-row"><span>Durasi</span><strong>{{ $durationMonths }} bulan, {{ $payMode === 'upfront' ? 'bayar sekaligus' : 'bayar per bulan' }}</strong></div>
            <div class="booking-amount-box">
                <span>Perkiraan tagihan pertama</span>
                <strong>Rp{{ number_format($estimate, 0, ',', '.') }}</strong>
            </div>
            <p class="booking-cost-footnote">Tagihan resmi dibuat setelah pesanan dikonfirmasi.</p>
        </section>

        <form method="GET" action="{{ route('resident.book.payment', $kost) }}" class="booking-actions booking-actions-between">
            <a href="{{ route('resident.book.period', $kost) }}" class="btn btn-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary">Lanjut ke pembayaran</button>
        </form>
    </div>
</x-layout>
