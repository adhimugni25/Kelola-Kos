@php
    $extension = strtolower(pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    $isImage = in_array($extension, ['jpg', 'jpeg', 'png'], true);
@endphp

<x-layout :title="'Tinjau pembayaran ' . $payment->invoice->period">
    <div class="page" style="max-width: 860px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="note" style="text-decoration:none;">&larr; Antrean pembayaran</a>
        </p>

        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Pembayaran {{ $payment->invoice->period }}</h1>
                <p class="page-subtitle">{{ $payment->resident->full_name }} · {{ $payment->invoice->kost->name }}</p>
            </div>
            <span class="chip {{ $payment->status->value === 'approved' ? 'chip-paid' : '' }} {{ $payment->status->value === 'rejected' ? 'chip-danger' : '' }}">
                {{ $payment->status->label() }}
            </span>
        </div>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ session('warning') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 8px 0; overflow-x:auto; margin-bottom: 20px;">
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

        <div class="glass" style="padding: 20px; margin-bottom: 20px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Bukti transfer</h2>
            <p class="note" style="margin:0 0 8px;">
                Metode: {{ $payment->method }} · dikirim {{ $payment->created_at->format('d/m/Y H:i') }}
            </p>
            <p class="note" style="margin:0 0 8px;">
                Kanal: {{ $payment->paymentChannel?->label ?? $payment->method }}
                @if ($payment->paymentChannel)
                    ({{ $payment->paymentChannel->type->label() }})
                @endif
            </p>

            @if ($isImage)
                <img src="{{ route('manage.kosts.payments.proof', [$kost, $payment]) }}"
                    alt="Bukti pembayaran {{ $payment->invoice->period }}"
                    style="border-radius:12px;display:block;max-width:100%;">
            @else
                <p style="margin:0;">
                    <a href="{{ route('manage.kosts.payments.proof', [$kost, $payment]) }}" class="nav-link">Buka berkas bukti (PDF)</a>
                </p>
            @endif
        </div>

        @if ($payment->status->value === 'submitted')
            <div class="glass" style="padding: 20px; margin-bottom: 16px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Setujui</h2>
                <p class="note" style="margin:0 0 12px;">Status tagihan menjadi lunas. Email bukti dikirim setelah status tersimpan.</p>

                <form method="POST" action="{{ route('manage.kosts.payments.approve', [$kost, $payment]) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-primary">Setujui dan kirim bukti</button>
                </form>
            </div>

            <div class="glass" style="padding: 20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Tolak</h2>

                <form method="POST" action="{{ route('manage.kosts.payments.reject', [$kost, $payment]) }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="label" for="reject_reason">Alasan singkat</label>
                        <input class="input @error('reject_reason') is-invalid @enderror" id="reject_reason" name="reject_reason"
                            value="{{ old('reject_reason') }}" required maxlength="255">
                        @error('reject_reason') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-secondary">Tolak bukti</button>
                </form>
            </div>
        @elseif ($payment->status->value === 'approved')
            <div class="glass" style="padding: 20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Lunas</h2>
                <p class="note" style="margin:0 0 12px;">
                    Disetujui oleh {{ $payment->reviewer?->name ?? '—' }}
                    @if ($payment->reviewed_at)
                        pada {{ $payment->reviewed_at->format('d/m/Y H:i') }}
                    @endif
                    . Status tidak bisa disetujui dua kali.
                </p>

                <form method="POST" action="{{ route('manage.kosts.payments.resend', [$kost, $payment]) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Kirim ulang email bukti</button>
                </form>
            </div>
        @else
            <div class="glass" style="padding: 20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Ditolak</h2>
                <p class="note" style="margin:0;">
                    Alasan: {{ $payment->reject_reason ?: '—' }}.
                    Penghuni bisa mengunggah bukti baru pada tagihan yang sama.
                </p>
            </div>
        @endif
    </div>
</x-layout>
