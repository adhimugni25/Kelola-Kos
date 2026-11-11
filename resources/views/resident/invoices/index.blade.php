<x-layout title="Tagihan — Kelola Kos">
    <div class="page">
        <h1 class="page-title">Tagihan</h1>
        <p class="page-subtitle">Hanya tagihan milik akun ini. Buka satu tagihan untuk melihat baris dan statusnya.</p>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Kos</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="mono">{{ $invoice->period }}</td>
                            <td>{{ $invoice->kost->name }}</td>
                            <td class="mono">Rp{{ number_format($invoice->total(), 0, ',', '.') }}</td>
                            <td>
                                <span class="chip {{ $invoice->isPaid() ? 'chip-paid' : '' }} {{ $invoice->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                    {{ $invoice->status->label() }}
                                </span>
                            </td>
                            <td class="actions">
                                <a href="{{ route('resident.invoices.show', $invoice) }}" class="nav-link">Buka</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note" style="padding:20px;">
                                Belum ada tagihan. Tagihan pertama muncul setelah kamu memesan kamar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
