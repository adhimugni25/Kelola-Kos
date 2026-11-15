<x-layout :title="'Konfirmasi pemesanan ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 5, 'room' => $room])

        <section class="glass booking-panel booking-review-panel" aria-labelledby="confirmation-title">
            <h2 class="booking-panel-title" id="confirmation-title">Konfirmasi metode pembayaran</h2>
            <div class="booking-review-row"><span>Kamar</span><strong>{{ $room->code }}</strong></div>
            <div class="booking-review-row"><span>Metode bayar</span><strong>{{ $channel->provider ?: $channel->label }} / {{ $channel->type->label() }}</strong></div>
            @if ($channel->account_number)
                <div class="booking-review-row"><span>Nomor tujuan</span><strong class="mono">{{ $channel->account_number }}</strong></div>
            @endif
            @if ($channel->account_name)
                <div class="booking-review-row"><span>Nama pemilik</span><strong>{{ $channel->account_name }}</strong></div>
            @endif
            @if ($channel->instructions)
                <p class="booking-panel-note">{{ $channel->instructions }}</p>
            @endif
            <div class="booking-amount-box">
                <span>Perkiraan tagihan pertama</span>
                <strong>Rp{{ number_format($firstInvoiceEstimate, 0, ',', '.') }}</strong>
            </div>
        </section>

        <p class="booking-panel-note booking-confirm-note">Tagihan resmi akan dibuat setelah pesanan dikirim. Kamu dapat mengunggah bukti pembayaran dari halaman tagihan.</p>

        <form method="POST" action="{{ route('resident.book.confirm', $kost) }}" class="booking-actions booking-actions-between">
            @csrf
            <a href="{{ route('resident.book.payment', $kost) }}" class="btn btn-secondary">Ganti metode</a>
            <button type="submit" class="btn btn-primary">Buat tagihan dan lanjut bayar</button>
        </form>
    </div>
</x-layout>
