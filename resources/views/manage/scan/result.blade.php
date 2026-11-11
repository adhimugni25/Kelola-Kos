<x-layout :title="'Hasil scan ' . $payment->invoice->period">
    <div class="page" style="max-width: 760px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('manage.kosts.scan.index', $kost) }}" class="note" style="text-decoration:none;">&larr; Scan lagi</a>
        </p>

        @include('manage.partials.nav', ['kost' => $kost])

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ session('warning') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 20px; margin-bottom: 16px;">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;">
                <div>
                    <h2 style="font-size:20px;margin:0;">{{ $payment->invoice->kost->name }}</h2>
                    <p class="note" style="margin:4px 0 0;">{{ $payment->invoice->kost->address }}</p>
                </div>
                <span class="chip {{ $payment->invoice->isPaid() ? 'chip-paid' : '' }}">
                    {{ $payment->invoice->status->label() }}
                </span>
            </div>

            <p class="note" style="margin:14px 0 0;">
                Penghuni: <strong style="color:var(--text);">{{ $payment->resident->full_name }}</strong><br>
                Periode: <span class="mono">{{ $payment->invoice->period }}</span><br>
                Metode: {{ $payment->method }}<br>
                Bukti dikirim: {{ $payment->created_at->format('d/m/Y H:i') }}<br>
                Terakhir ditinjau: {{ $payment->reviewer?->name ?? '—' }}
                @if ($payment->reviewed_at)
                    · {{ $payment->reviewed_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>

        <div class="glass" style="padding: 8px 0; overflow-x:auto; margin-bottom: 16px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Baris tagihan</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payment->invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="mono">Rp{{ number_format($item->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="font-weight:600;">Total</td>
                        <td class="mono" style="font-weight:600;">Rp{{ number_format($payment->invoice->total(), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($payment->invoice->isPaid())
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Sudah lunas</h2>
                <p class="note" style="margin:0;">Tidak ada perubahan status yang diperlukan.</p>
            </div>
        @else
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Perbaiki status</h2>
                <p class="note" style="margin:0 0 12px;">
                    Bukti ini transaksi yang sama. Tombol ini mengubah pembayaran yang ada menjadi lunas,
                    bukan membuat pembayaran baru.
                </p>

                <form method="POST" action="{{ route('manage.kosts.payments.mark-paid', [$kost, $payment]) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-primary">Ubah status jadi lunas</button>
                </form>
            </div>
        @endif
    </div>
</x-layout>
