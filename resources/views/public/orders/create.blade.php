@php
    $owner = config('kelola.owner');
@endphp

<x-layout title="Pesan paket — Kelola Kos">
    <div class="page" style="max-width: 760px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('home') }}" class="note" style="text-decoration:none;">&larr; Kembali ke beranda</a>
        </p>

        <h1 class="page-title">Pesan paket Kelola Kos</h1>
        <p class="page-subtitle">Isi data kos Anda. Akun pengelola dibuat setelah pembayaran dikonfirmasi pemilik sistem.</p>

        @error('plan_months')
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $message }}</p>
        @enderror

        @if ($channels->isEmpty())
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Kanal pembayaran belum tersedia</h2>
                <p class="note" style="margin:0 0 12px;">
                    Pemilik sistem belum membuka kanal pembayaran. Hubungi
                    <a href="mailto:{{ $owner['email'] }}">{{ $owner['email'] }}</a>
                    atau WhatsApp {{ $owner['whatsapp'] }} untuk menyelesaikan pesanan.
                </p>
                <a href="{{ route('home') }}" class="btn btn-secondary">Kembali ke beranda</a>
            </div>
        @else
            <div class="glass" style="padding:24px;">
                <form method="POST" action="{{ route('public.orders.store') }}">
                    @csrf

                    <div class="field">
                        <label class="label" for="plan_months">Paket langganan</label>
                        <select class="input @error('plan_months') is-invalid @enderror" id="plan_months" name="plan_months" required>
                            @foreach ($plans as $option)
                                <option value="{{ $option['months'] }}"
                                    data-label="{{ $option['label'] }}"
                                    data-price="Rp{{ number_format($option['price'], 0, ',', '.') }}"
                                    data-note="{{ $option['note'] }}"
                                    @selected((int) old('plan_months', $plan['months']) === (int) $option['months'])>
                                    {{ $option['label'] }} — Rp{{ number_format($option['price'], 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan_months') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="glass" style="padding:14px;margin-bottom:16px;border-radius:12px;">
                        <p class="note" style="margin:0 0 4px;">Ringkasan paket</p>
                        <p id="plan-summary" style="margin:0;font-size:17px;font-weight:600;"></p>
                        <p id="plan-summary-note" class="note" style="margin:4px 0 0;"></p>
                    </div>

                    <div class="field">
                        <label class="label" for="full_name">Nama lengkap</label>
                        <input class="input @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                            value="{{ old('full_name') }}" required>
                        @error('full_name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="email">Email</label>
                        <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                            value="{{ old('email') }}" required>
                        <p class="note" style="margin:6px 0 0;">Tautan aktivasi akun dikirim ke email ini.</p>
                        @error('email') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="phone">Nomor WhatsApp</label>
                        <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone"
                            value="{{ old('phone') }}" required>
                        @error('phone') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="kost_name">Nama kos</label>
                        <input class="input @error('kost_name') is-invalid @enderror" id="kost_name" name="kost_name"
                            value="{{ old('kost_name') }}" required>
                        @error('kost_name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="kost_address">Alamat kos</label>
                        <textarea class="input @error('kost_address') is-invalid @enderror" id="kost_address"
                            name="kost_address" rows="3" required>{{ old('kost_address') }}</textarea>
                        @error('kost_address') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="note">Catatan tambahan</label>
                        <textarea class="input @error('note') is-invalid @enderror" id="note" name="note"
                            rows="3">{{ old('note') }}</textarea>
                        @error('note') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="payment_channel_id">Kanal pembayaran</label>
                        <select class="input @error('payment_channel_id') is-invalid @enderror" id="payment_channel_id"
                            name="payment_channel_id" required>
                            <option value="">Pilih kanal pembayaran</option>
                            @foreach ($channels as $channel)
                                <option value="{{ $channel->id }}" @selected((string) old('payment_channel_id') === (string) $channel->id)>
                                    {{ $channel->label }} — {{ $channel->type->label() }}
                                </option>
                            @endforeach
                        </select>
                        <p class="note" style="margin:6px 0 0;">Instruksi dan QRIS muncul di halaman pesanan setelah formulir dikirim.</p>
                        @error('payment_channel_id') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Buat pesanan</button>
                </form>
            </div>
        @endif
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const select = document.getElementById('plan_months');
            const summary = document.getElementById('plan-summary');
            const note = document.getElementById('plan-summary-note');

            if (! select || ! summary || ! note) {
                return;
            }

            function sync() {
                const option = select.options[select.selectedIndex];
                summary.textContent = option.dataset.label + ' — ' + option.dataset.price;
                note.textContent = option.dataset.note || '';
            }

            select.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-layout>
