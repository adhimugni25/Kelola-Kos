<x-layout :title="'Pembayaran ' . $kost->name">
    <div class="page">
        <x-menu-shell title="Pembayaran masuk" subtitle="Antrean bukti yang menunggu tinjauan. Setujui menyimpan status lunas lalu mengirim email bukti.">
            <x-menu-toolbar placeholder="Cari penghuni atau periode" :search="$search" :reset-url="route('manage.kosts.payments.index', $kost)">
                <x-slot:filters>
                    <label class="menu-filter">
                        <span>Status pembayaran</span>
                        <select name="status">
                            <option value="">Semua status</option>
                            @foreach (\App\Enums\PaymentStatus::cases() as $paymentStatus)
                                <option value="{{ $paymentStatus->value }}" @selected($status === $paymentStatus->value)>{{ $paymentStatus->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                </x-slot:filters>
            </x-menu-toolbar>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ session('warning') }}</p>
        @endif

        <section style="margin-bottom: 28px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Menunggu tinjauan</h2>

            <div class="glass table-wrap" style="padding: 8px 0;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Dikirim</th>
                            <th>Penghuni</th>
                            <th>Periode</th>
                            <th>Total</th>
                            <th>Kanal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pending as $payment)
                            <tr>
                                <td class="note">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $payment->resident->full_name }}</td>
                                <td class="mono">{{ $payment->invoice->period }}</td>
                                <td class="mono">Rp{{ number_format($payment->invoice->total(), 0, ',', '.') }}</td>
                                <td>{{ $payment->paymentChannel?->label ?? $payment->method }}</td>
                                <td class="actions">
                                    <a href="{{ route('manage.kosts.payments.show', [$kost, $payment]) }}" class="nav-link">Tinjau</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="note" style="padding:20px;">Tidak ada bukti yang menunggu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-menu-pagination :paginator="$pending" />
        </section>

        <section>
            <h2 style="font-size:18px;margin:0 0 10px;">Sudah ditinjau</h2>

            <div class="glass table-wrap" style="padding: 8px 0;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ditinjau</th>
                            <th>Penghuni</th>
                            <th>Periode</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviewed as $payment)
                            <tr>
                                <td class="note">{{ $payment->reviewed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ $payment->resident->full_name }}</td>
                                <td class="mono">{{ $payment->invoice->period }}</td>
                                <td class="mono">Rp{{ number_format($payment->invoice->total(), 0, ',', '.') }}</td>
                                <td>
                                    <span class="chip {{ $payment->status->value === 'approved' ? 'chip-paid' : '' }} {{ $payment->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                        {{ $payment->status->label() }}
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="{{ route('manage.kosts.payments.show', [$kost, $payment]) }}" class="nav-link">Buka</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="note" style="padding:20px;">Belum ada pembayaran yang ditinjau.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-menu-pagination :paginator="$reviewed" />
        </section>
        </x-menu-shell>
    </div>
</x-layout>
