<x-layout :title="'Bukti lunas ' . $payment->invoice->period . ' — Kelola Kos'">
    <div class="page" style="max-width: 760px;">
        @if ($backUrl)
            <p style="margin:0 0 12px;">
                <a href="{{ $backUrl }}" class="note" style="text-decoration:none;">&larr; Kembali ke tagihan</a>
            </p>
        @endif

        <div class="glass" style="padding: 24px;">
            @include('receipts.partials.summary')
        </div>
    </div>
</x-layout>
