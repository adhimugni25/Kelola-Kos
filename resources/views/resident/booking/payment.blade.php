<x-layout :title="'Pembayaran — ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 5, 'room' => $room])

        @if ($errors->any())
            <p class="status booking-alert" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($channels->isEmpty())
            <div class="glass booking-panel">
                <h2 style="font-size:18px;margin:0 0 8px;">Metode pembayaran belum tersedia</h2>
                <p class="note" style="margin:0;">Pengelola kos belum menambahkan metode pembayaran aktif. Hubungi pengelola sebelum melanjutkan.</p>
            </div>
        @else
            <form method="POST" action="{{ route('resident.book.payment.store', $kost) }}" class="booking-form" data-payment-form>
                @csrf
                @php
                    $paymentTabs = [
                        'bank_transfer' => 'Transfer bank',
                        'virtual_account' => 'Virtual account',
                        'ewallet' => 'E-Wallet',
                        'qris' => 'QRIS',
                    ];
                    $availableTypes = collect(array_keys($paymentTabs))->filter(fn (string $type): bool => $channels->has($type))->values();
                    $initialType = $channels->first(fn ($items, $type): bool => $items->contains(fn ($channel): bool => (string) $selectedChannelId === (string) $channel->id))?->first()?->type->value
                        ?? $availableTypes->first();
                    $currency = fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
                @endphp

                <section class="glass booking-panel booking-payment-panel" aria-labelledby="payment-title">
                    <h2 class="booking-panel-title" id="payment-title">Metode pembayaran</h2>
                    <div class="booking-payment-tabs" role="tablist" aria-label="Jenis metode pembayaran">
                        @foreach ($paymentTabs as $type => $label)
                            @if ($channels->has($type))
                                <button type="button" class="booking-payment-tab" id="payment-tab-{{ $type }}" role="tab"
                                    aria-controls="payment-panel-{{ $type }}" aria-selected="{{ $type === $initialType ? 'true' : 'false' }}"
                                    tabindex="{{ $type === $initialType ? '0' : '-1' }}" data-payment-tab="{{ $type }}">
                                    {{ $label }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    @foreach ($paymentTabs as $type => $label)
                        @if ($channels->has($type))
                            <div class="booking-payment-content" id="payment-panel-{{ $type }}" role="tabpanel"
                                aria-labelledby="payment-tab-{{ $type }}" data-payment-panel="{{ $type }}"
                                @if ($type !== $initialType) hidden @endif>
                                <p class="booking-payment-hint">Pilih rekening tujuan pembayaran:</p>
                                <div class="booking-channel-list">
                                    @foreach ($channels[$type] as $channel)
                                        @php
                                            $logo = \App\Services\PaymentCatalog::logoFor($channel->type, $channel->provider);
                                            $isSelected = (string) $selectedChannelId === (string) $channel->id;
                                        @endphp
                                        <label class="booking-channel-card {{ $isSelected ? 'is-selected' : '' }}" data-channel-card>
                                            <input type="radio" name="payment_channel_id" value="{{ $channel->id }}"
                                                @checked($isSelected) @if ($type === $initialType) required @endif data-payment-choice>
                                            @if ($logo)
                                                <span class="booking-channel-logo">
                                                    <img src="{{ asset($logo) }}" alt="Logo {{ $channel->provider ?: $channel->label }}" width="96" height="40">
                                                </span>
                                            @else
                                                <span class="booking-channel-name-mark" aria-hidden="true">{{ strtoupper(mb_substr($channel->provider ?: $channel->label, 0, 2)) }}</span>
                                            @endif
                                            <span class="booking-channel-copy">
                                                <strong>{{ $channel->provider ?: $channel->label }}</strong>
                                                @if ($channel->account_number)
                                                    <span class="booking-channel-meta mono">{{ $channel->account_number }}@if ($channel->account_name) <span>·</span> a.n. {{ $channel->account_name }}@endif</span>
                                                @elseif ($channel->instructions)
                                                    <span class="booking-channel-meta">{{ $channel->instructions }}</span>
                                                @endif
                                            </span>
                                            <span class="booking-channel-check" aria-hidden="true">✓</span>
                                            @if ($channel->qrDataUri())
                                                <span class="booking-channel-qr">
                                                    <img src="{{ $channel->qrDataUri() }}" alt="Kode QR {{ $channel->label }}" width="220" height="220">
                                                </span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="booking-amount-box">
                        <span>Nominal perkiraan tagihan pertama</span>
                        <strong>{{ $currency($firstInvoiceEstimate) }}</strong>
                    </div>
                    <p class="booking-payment-note">Tagihan resmi dan tanggal jatuh tempo ditampilkan setelah pesanan dibuat.</p>
                </section>

                @error('payment_channel_id') <p class="error">{{ $message }}</p> @enderror
                <section class="glass booking-panel booking-upload-panel" aria-labelledby="upload-title">
                    <h2 class="booking-panel-title" id="upload-title">Bukti pembayaran diunggah setelah tagihan dibuat</h2>
                    <p class="booking-panel-note">Setelah pesanan dikonfirmasi, halaman tagihan akan menyediakan formulir untuk mengirim bukti transaksi.</p>
                </section>
                <div class="booking-actions booking-actions-between">
                    <a href="{{ route('resident.book.review', $kost) }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Lanjut konfirmasi</button>
                </div>
            </form>
        @endif
    </div>
</x-layout>
