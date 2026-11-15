<x-layout :title="'Tagihan ' . $invoice->period . ' — Kelola Kos'">
    <div class="page" style="max-width: 860px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('resident.invoices.index') }}" class="note" style="text-decoration:none;">&larr; Semua tagihan</a>
        </p>

        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Tagihan {{ $invoice->period }}</h1>
                <p class="page-subtitle">{{ $invoice->kost->name }} · jatuh tempo {{ $invoice->due_date->format('d/m/Y') }}</p>
            </div>
            <span class="chip {{ $invoice->isPaid() ? 'chip-paid' : '' }} {{ $invoice->status->value === 'rejected' ? 'chip-danger' : '' }}">
                {{ $invoice->status->label() }}
            </span>
        </div>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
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
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="mono">Rp{{ number_format($item->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="font-weight:600;">Total</td>
                        <td class="mono" style="font-weight:600;">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <div class="glass" style="padding: 20px; margin-bottom: 20px;">
                <h2 style="font-size:18px;margin:0 0 10px;">Riwayat bukti</h2>

                @foreach ($invoice->payments as $payment)
                    <div style="border-top:1px solid var(--line);padding:10px 0;">
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;">
                            <div>
                                <span style="font-weight:600;">{{ $payment->method }}</span>
                                <span class="note">· dikirim {{ $payment->created_at->format('d/m/Y H:i') }}</span>
                                @if ($payment->reviewed_at)
                                    <span class="note">· ditinjau {{ $payment->reviewed_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <span class="chip {{ $payment->status->value === 'approved' ? 'chip-paid' : '' }} {{ $payment->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                {{ $payment->status->label() }}
                            </span>
                        </div>

                        @if ($payment->reject_reason)
                            <p class="note" style="margin:6px 0 0;color:var(--danger);">
                                Alasan ditolak: {{ $payment->reject_reason }}
                            </p>
                        @endif

                        <p style="margin:6px 0 0;">
                            <a href="{{ route('resident.payments.proof', $payment) }}" class="nav-link">Lihat bukti</a>
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($invoice->status->value === 'paid')
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Lunas</h2>
                <p class="note" style="margin:0;">
                    Pembayaran sudah disetujui
                    @if ($approvedPayment?->reviewed_at)
                        pada {{ $approvedPayment->reviewed_at->format('d/m/Y H:i') }}
                    @endif
                    . Bukti dan email dikirim ke {{ $invoice->resident->email }}.
                </p>

                <p style="margin:14px 0 0;">
                    <a href="{{ route('resident.invoices.receipt', $invoice) }}" class="btn btn-primary">Lihat bukti + QR</a>
                </p>
            </div>
        @elseif ($invoice->status->value === 'pending_review')
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Menunggu tinjauan</h2>
                <p class="note" style="margin:0;">Bukti sudah masuk. Pengelola kos akan menyetujui atau menolak. Kamu tidak bisa mengubah status sendiri.</p>
            </div>
        @else
            <div class="glass booking-panel invoice-pay-panel">
                <h2 class="booking-panel-title">Bayar tagihan</h2>

                @if ($invoice->status->value === 'rejected' && $latestPayment?->reject_reason)
                    <p class="note" style="margin:0 0 12px;color:var(--danger);">
                        Bukti sebelumnya ditolak: {{ $latestPayment->reject_reason }}. Unggah bukti baru.
                    </p>
                @endif

                <div class="booking-amount-box">
                    <span>Nominal yang harus dibayar</span>
                    <strong>Rp{{ number_format($invoice->total(), 0, ',', '.') }}</strong>
                </div>

                @if ($channels->isEmpty())
                    <div style="margin-bottom:16px;">
                        <p class="note" style="margin:0 0 4px;">Transfer ke rekening kos:</p>
                        @if ($invoice->kost->bank_account_number)
                            <p style="margin:0;font-size:15px;">
                                <strong>{{ $invoice->kost->bank_name ?: 'Bank' }}</strong>
                                <span class="mono">{{ $invoice->kost->bank_account_number }}</span>
                                · a.n. {{ $invoice->kost->bank_account_name ?: '—' }}
                            </p>
                        @else
                            <p class="note" style="margin:0;">Rekening belum diisi pengelola. Hubungi pengelola kos.</p>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('resident.invoices.payments.store', $invoice) }}" enctype="multipart/form-data" class="invoice-pay-form">
                    @csrf

                    @php
                        $channelTypes = [
                            'bank_transfer' => 'Transfer bank',
                            'virtual_account' => 'Virtual account',
                            'ewallet' => 'E-Wallet',
                            'qris' => 'QRIS',
                        ];
                        $activeChannels = $channels->groupBy(fn ($channel): string => $channel->type->value);
                        $hasCash = true;
                        $oldChannelId = (string) old('payment_channel_id', '');
                        $initialType = $channels->first(fn ($channel): bool => (string) $channel->id === $oldChannelId)?->type->value
                            ?? $activeChannels->keys()->first();
                        $hasPaymentTabs = $activeChannels->isNotEmpty();
                    @endphp

                    @if ($hasPaymentTabs)
                        <fieldset class="invoice-payment-methods">
                            <legend class="booking-panel-title">Pilih metode pembayaran</legend>
                            <div class="booking-payment-tabs" role="tablist" aria-label="Jenis metode pembayaran">
                                @foreach ($channelTypes as $type => $label)
                                    @if ($activeChannels->has($type))
                                        <button type="button" class="booking-payment-tab" id="invoice-tab-{{ $type }}" role="tab"
                                            aria-controls="invoice-panel-{{ $type }}" aria-selected="{{ $type === $initialType ? 'true' : 'false' }}"
                                            tabindex="{{ $type === $initialType ? '0' : '-1' }}" data-payment-tab="{{ $type }}">
                                            {{ $label }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>

                            @foreach ($channelTypes as $type => $label)
                                @if ($activeChannels->has($type))
                                    <div class="booking-payment-content" id="invoice-panel-{{ $type }}" role="tabpanel"
                                        aria-labelledby="invoice-tab-{{ $type }}" data-payment-panel="{{ $type }}"
                                        @if ($type !== $initialType) hidden @endif>
                                        <div class="booking-channel-list">
                                            @foreach ($activeChannels[$type] as $channel)
                                                @php
                                                    $logo = \App\Services\PaymentCatalog::logoFor($channel->type, $channel->provider);
                                                    $selected = $oldChannelId === (string) $channel->id;
                                                @endphp
                                                <label class="booking-channel-card {{ $selected ? 'is-selected' : '' }}" data-channel-card>
                                                    <input type="radio" name="payment_channel_id" value="{{ $channel->id }}"
                                                        @checked($selected) @if ($type === $initialType) required @endif data-payment-choice>
                                                    @if ($logo)
                                                        <span class="booking-channel-logo">
                                                            <img src="{{ asset($logo) }}" alt="Logo {{ $channel->provider ?: $channel->label }}" width="96" height="40">
                                                        </span>
                                                    @else
                                                        <span class="booking-channel-name-mark" aria-hidden="true">{{ strtoupper(mb_substr($channel->provider ?: $channel->label, 0, 2)) }}</span>
                                                    @endif
                                                    <span class="booking-channel-copy">
                                                        <strong>{{ $channel->provider ?: $channel->label }}</strong>
                                                        <span class="booking-channel-meta">{{ $channel->type->label() }}</span>
                                                        @if ($channel->account_number)
                                                            <span class="booking-channel-meta mono">{{ $channel->account_number }}@if ($channel->account_name) · a.n. {{ $channel->account_name }}@endif</span>
                                                        @endif
                                                    </span>
                                                    <span class="booking-channel-check" aria-hidden="true">✓</span>
                                                    @if ($channel->instructions)
                                                        <span class="booking-channel-qr booking-channel-instructions">{{ $channel->instructions }}</span>
                                                    @endif
                                                    @if ($channel->qrDataUri())
                                                        <span class="booking-channel-qr">
                                                            <img src="{{ $channel->qrDataUri() }}" alt="QRIS {{ $channel->label }}" width="220" height="220">
                                                        </span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </fieldset>
                    @endif

                    <div class="field invoice-cash-choice">
                        <label class="booking-choice">
                            <input type="radio" name="payment_channel_id" value="cash" @checked($oldChannelId === 'cash') @required(! $hasPaymentTabs)>
                            <span>
                                <strong>Tunai ke pengelola</strong>
                                <span class="note">Pilih bila pembayaran diserahkan langsung.</span>
                            </span>
                        </label>
                        @error('payment_channel_id') <p class="error">{{ $message }}</p> @enderror
                        @error('method') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="proof">Bukti transaksi</label>
                        <input class="input" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                        <p class="note invoice-upload-note">JPG, PNG, atau PDF, maksimal 4 MB.</p>
                        @error('proof') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Kirim bukti pembayaran</button>
                </form>

            </div>
        @endif
    </div>
</x-layout>
