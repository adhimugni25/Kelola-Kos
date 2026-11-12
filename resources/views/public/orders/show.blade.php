@php
    $owner = config('kelola.owner');
    $status = $order->status->value;
    $canUpload = in_array($status, ['pending_payment', 'rejected'], true);
@endphp

<x-layout :title="'Pesanan ' . $order->plan_label . ' — Kelola Kos'">
    <div class="page" style="max-width: 760px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('home') }}" class="note" style="text-decoration:none;">&larr; Beranda</a>
        </p>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Pesanan {{ $order->plan_label }}</h1>
                <p class="page-subtitle">Kode pesanan <span class="mono">{{ $order->code }}</span></p>
            </div>
            <span class="chip {{ $status === 'approved' ? 'chip-paid' : '' }} {{ $status === 'rejected' ? 'chip-danger' : '' }}">
                {{ $order->status->label() }}
            </span>
        </div>

        <div class="glass" style="padding:20px;margin-bottom:16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Ringkasan</h2>

            <p class="note" style="margin:0 0 4px;">Nama pemesan</p>
            <p style="margin:0 0 10px;">{{ $order->full_name }}</p>

            <p class="note" style="margin:0 0 4px;">Email</p>
            <p style="margin:0 0 10px;">{{ $order->email }}</p>

            <p class="note" style="margin:0 0 4px;">Kos</p>
            <p style="margin:0 0 10px;">{{ $order->kost_name }} · {{ $order->kost_address }}</p>

            <p class="note" style="margin:0 0 4px;">Paket</p>
            <p style="margin:0 0 10px;">{{ $order->plan_label }}</p>

            <p class="note" style="margin:0 0 4px;">Nominal</p>
            <p class="mono" style="margin:0 0 10px;font-size:17px;font-weight:600;">Rp{{ number_format($order->amount, 0, ',', '.') }}</p>

            <p class="note" style="margin:0 0 4px;">Metode pembayaran</p>
            <p style="margin:0 0 10px;">{{ $order->paymentChannel?->label ?? $order->method ?? '—' }}</p>

            @if ($order->note)
                <p class="note" style="margin:0 0 4px;">Catatan</p>
                <p style="margin:0;">{{ $order->note }}</p>
            @endif
        </div>

        @if ($order->status->value === 'rejected' && $order->reject_reason)
            <div class="glass" style="padding:20px;margin-bottom:16px;border-color: var(--danger);">
                <h2 style="font-size:18px;margin:0 0 8px;">Pesanan ditolak</h2>
                <p class="note" style="margin:0;color:var(--danger);">{{ $order->reject_reason }}</p>
                <p class="note" style="margin:8px 0 0;">Unggah bukti pembayaran baru untuk mengirim ulang pesanan.</p>
            </div>
        @endif

        @if ($order->status->value === 'approved')
            <div class="glass" style="padding:20px;margin-bottom:16px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Pesanan disetujui</h2>
                <p class="note" style="margin:0;">
                    Tautan aktivasi akun sudah dikirim ke {{ $order->email }}. Buka tautan tersebut untuk membuat sandi
                    dan mulai memakai Kelola Kos. Jika email tidak masuk, hubungi
                    <a href="mailto:{{ $owner['email'] }}">{{ $owner['email'] }}</a>.
                </p>
            </div>
        @elseif ($order->status->value === 'submitted')
            <div class="glass" style="padding:20px;margin-bottom:16px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Menunggu konfirmasi pemilik sistem</h2>
                <p class="note" style="margin:0;">Bukti pembayaran sudah diterima. Pemilik sistem akan memeriksa dan mengirim tautan aktivasi ke email Anda.</p>
            </div>
        @endif

        @if ($order->paymentChannel)
            <div class="glass" style="padding:20px;margin-bottom:16px;">
                <h2 style="font-size:18px;margin:0 0 10px;">Instruksi pembayaran</h2>
                <p style="margin:0 0 6px;font-weight:600;">
                    {{ $order->paymentChannel->label }}
                    <span class="note">· {{ $order->paymentChannel->type->label() }}</span>
                </p>

                @if ($order->paymentChannel->provider || $order->paymentChannel->account_number)
                    <p style="margin:0 0 8px;font-size:15px;">
                        <strong>{{ $order->paymentChannel->provider ?: $order->paymentChannel->label }}</strong>
                        @if ($order->paymentChannel->account_number)
                            <span class="mono">{{ $order->paymentChannel->account_number }}</span>
                            · a.n. {{ $order->paymentChannel->account_name ?: '—' }}
                        @endif
                    </p>
                @endif

                @if ($order->paymentChannel->instructions)
                    <p class="note" style="margin:0 0 8px;white-space:pre-line;">{{ $order->paymentChannel->instructions }}</p>
                @endif

                @if ($order->paymentChannel->qrDataUri())
                    <img src="{{ $order->paymentChannel->qrDataUri() }}" alt="QRIS {{ $order->paymentChannel->label }}"
                        style="background:#fff;border-radius:12px;margin-top:8px;max-width:220px;padding:8px;">
                @endif

                <p class="note" style="margin:10px 0 0;">Nominal: <span class="mono">Rp{{ number_format($order->amount, 0, ',', '.') }}</span></p>
            </div>
        @endif

        @if ($canUpload)
            <div class="glass" style="padding:20px;margin-bottom:16px;">
                <h2 style="font-size:18px;margin:0 0 8px;">
                    {{ $order->proof_path ? 'Ganti bukti pembayaran' : 'Unggah bukti pembayaran' }}
                </h2>

                <form method="POST" action="{{ route('public.orders.proof', $order->code) }}" enctype="multipart/form-data">
                    @csrf

                    <div class="field">
                        <label class="label" for="proof">Foto bukti</label>
                        <input class="input" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                        <p class="note" style="margin:6px 0 0;">JPG, PNG, atau PDF, maksimal 4 MB.</p>
                        @error('proof') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Kirim bukti</button>
                </form>
            </div>
        @endif

        <p class="note" style="margin:0;">
            Butuh bantuan? Hubungi <a href="mailto:{{ $owner['email'] }}">{{ $owner['email'] }}</a>
            atau WhatsApp {{ $owner['whatsapp'] }}.
        </p>
    </div>
</x-layout>
