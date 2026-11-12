@php
    $owner = config('kelola.owner');
@endphp

<x-layout :title="'Pesanan ' . $order->code . ' — Kelola Kos'">
    <div class="page" style="max-width: 900px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('admin.orders.index') }}" class="note" style="text-decoration:none;">&larr; Semua pesanan</a>
        </p>

        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">{{ $order->full_name }}</h1>
                <p class="page-subtitle">{{ $order->kost_name }} · kode <span class="mono">{{ $order->code }}</span></p>
            </div>
            <span class="chip {{ $order->status->value === 'approved' ? 'chip-paid' : '' }} {{ $order->status->value === 'rejected' ? 'chip-danger' : '' }}">
                {{ $order->status->label() }}
            </span>
        </div>

        @include('admin.partials.nav')

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ session('warning') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding:20px;margin-bottom:16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Data pemesan</h2>
            <p class="note" style="margin:0 0 4px;">Nama</p>
            <p style="margin:0 0 10px;">{{ $order->full_name }}</p>

            <p class="note" style="margin:0 0 4px;">Email</p>
            <p style="margin:0 0 10px;">{{ $order->email }}</p>

            <p class="note" style="margin:0 0 4px;">Telepon</p>
            <p style="margin:0 0 10px;">{{ $order->phone }}</p>

            <p class="note" style="margin:0 0 4px;">Alamat kos</p>
            <p style="margin:0;">{{ $order->kost_address }}</p>

            @if ($order->note)
                <p class="note" style="margin:10px 0 4px;">Catatan</p>
                <p style="margin:0;">{{ $order->note }}</p>
            @endif
        </div>

        <div class="glass" style="padding:20px;margin-bottom:16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Paket dan pembayaran</h2>

            <p class="note" style="margin:0 0 4px;">Paket</p>
            <p style="margin:0 0 10px;">{{ $order->plan_label }} ({{ $order->plan_months }} bulan)</p>

            <p class="note" style="margin:0 0 4px;">Nominal</p>
            <p class="mono" style="margin:0 0 10px;font-size:17px;font-weight:600;">Rp{{ number_format($order->amount, 0, ',', '.') }}</p>

            <p class="note" style="margin:0 0 4px;">Kanal</p>
            <p style="margin:0 0 10px;">
                {{ $order->paymentChannel?->label ?? $order->method ?? '—' }}
                @if ($order->paymentChannel)
                    <span class="note">· {{ $order->paymentChannel->type->label() }}</span>
                @endif
            </p>

            @if ($order->paymentChannel?->instructions)
                <p class="note" style="margin:0 0 10px;white-space:pre-line;">{{ $order->paymentChannel->instructions }}</p>
            @endif

            <p class="note" style="margin:0 0 4px;">Bukti pembayaran</p>
            @if ($order->proof_path)
                <p style="margin:0;">
                    <a href="{{ route('admin.orders.proof', $order) }}" class="nav-link">Unduh bukti pembayaran</a>
                </p>
            @else
                <p class="note" style="margin:0;">Belum diunggah.</p>
            @endif
        </div>

        @if ($order->reject_reason)
            <div class="glass" style="padding:20px;margin-bottom:16px;border-color: var(--danger);">
                <h2 style="font-size:18px;margin:0 0 8px;">Alasan penolakan</h2>
                <p class="note" style="margin:0;color:var(--danger);">{{ $order->reject_reason }}</p>
            </div>
        @endif

        <div class="glass" style="padding:20px;margin-bottom:16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Tinjauan</h2>

            <p class="note" style="margin:0 0 4px;">Ditinjau oleh</p>
            <p style="margin:0 0 10px;">{{ $order->reviewer?->name ?? '—' }}</p>

            <p class="note" style="margin:0 0 4px;">Waktu tinjauan</p>
            <p style="margin:0 0 10px;">{{ $order->reviewed_at?->format('d/m/Y H:i') ?? '—' }}</p>

            <p class="note" style="margin:0 0 4px;">Akun dan aktivasi</p>
            @if ($order->user)
                <p style="margin:0 0 4px;">Akun: {{ $order->user->email }}</p>
                @if ($activation)
                    <p class="note" style="margin:0;">
                        Tautan aktivasi dibuat {{ $activation->created_at->format('d/m/Y H:i') }},
                        berlaku sampai {{ $activation->expires_at->format('d/m/Y H:i') }},
                        status {{ $activation->used_at ? 'sudah dipakai' : 'belum dipakai' }}.
                    </p>
                @else
                    <p class="note" style="margin:0;">Belum ada tautan aktivasi.</p>
                @endif
            @else
                <p class="note" style="margin:0;">Akun pengelola belum dibuat.</p>
            @endif
        </div>

        <div class="glass" style="padding:20px;">
            @if ($order->status === \App\Enums\PlanOrderStatus::Submitted)
                <h2 style="font-size:18px;margin:0 0 8px;">Setujui pesanan</h2>
                <p class="note" style="margin:0 0 12px;">Akun pengelola dan kos dibuat setelah pesanan disetujui. Email aktivasi dikirim ke {{ $order->email }}.</p>

                <form method="POST" action="{{ route('admin.orders.approve', $order) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-primary">Setujui dan buat akun</button>
                </form>
            @elseif ($order->status === \App\Enums\PlanOrderStatus::Approved)
                <h2 style="font-size:18px;margin:0 0 8px;">Akun sudah dibuat</h2>
                <p class="note" style="margin:0 0 12px;">
                    Pengelola: {{ $order->user?->email ?? '—' }} · Kos: {{ $order->kost?->name ?? $order->kost_name }}.
                </p>

                <form method="POST" action="{{ route('admin.orders.resend', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Kirim ulang email aktivasi</button>
                </form>
            @else
                <p class="note" style="margin:0;">Pesanan ini belum siap disetujui.</p>
            @endif
        </div>

        @if ($order->status === \App\Enums\PlanOrderStatus::Submitted)
            <div class="glass" style="padding:20px;margin-top:16px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Tolak pesanan</h2>
                <p class="note" style="margin:0 0 12px;">Alasan dikirim ke email pemesan. Pemesan bisa mengunggah bukti baru.</p>

                <form method="POST" action="{{ route('admin.orders.reject', $order) }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="label" for="reject_reason">Alasan penolakan</label>
                        <input class="input @error('reject_reason') is-invalid @enderror" id="reject_reason"
                            name="reject_reason" value="{{ old('reject_reason') }}" required maxlength="255">
                        @error('reject_reason') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-secondary">Tolak dan kirim alasan</button>
                </form>
            </div>
        @endif

        <p class="note" style="margin:16px 0 0;">
            Kontak pemilik sistem: {{ $owner['name'] }} · {{ $owner['email'] }} · WhatsApp {{ $owner['whatsapp'] }}
        </p>
    </div>
</x-layout>
