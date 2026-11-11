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
            <div class="glass" style="padding: 20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Bayar tagihan</h2>

                @if ($invoice->status->value === 'rejected' && $latestPayment?->reject_reason)
                    <p class="note" style="margin:0 0 12px;color:var(--danger);">
                        Bukti sebelumnya ditolak: {{ $latestPayment->reject_reason }}. Unggah bukti baru.
                    </p>
                @endif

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
                    <p class="note" style="margin:6px 0 0;">Nominal: <span class="mono">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</span></p>
                </div>

                <form method="POST" action="{{ route('resident.invoices.payments.store', $invoice) }}" enctype="multipart/form-data">
                    @csrf

                    <div class="field">
                        <label class="label" for="method">Metode</label>
                        <select class="input" id="method" name="method">
                            <option value="transfer" @selected(old('method') === 'transfer')>Transfer bank</option>
                            <option value="cash" @selected(old('method') === 'cash')>Tunai ke pengelola</option>
                        </select>
                        @error('method') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="proof">Foto bukti</label>
                        <input class="input" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                        <p class="note" style="margin-top:6px;">JPG, PNG, atau PDF, maksimal 4 MB.</p>
                        @error('proof') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Kirim bukti</button>
                </form>
            </div>
        @endif
    </div>
</x-layout>
