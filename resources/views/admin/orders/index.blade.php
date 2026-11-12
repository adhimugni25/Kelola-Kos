<x-layout title="Pesanan Langganan — Kelola Kos">
    <div class="page">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Pesanan langganan</h1>
                <p class="page-subtitle">Pesanan paket dari pemilik kos. Konfirmasi setelah bukti pembayaran diperiksa.</p>
            </div>
        </div>

        @include('admin.partials.nav')

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass" style="padding:12px 16px;margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admin.orders.index') }}" class="chip {{ $status === null ? 'chip-paid' : '' }}" style="text-decoration:none;">
                Semua
            </a>
            @foreach (\App\Enums\PlanOrderStatus::cases() as $case)
                <a href="{{ route('admin.orders.index', ['status' => $case->value]) }}"
                    class="chip {{ $status === $case ? 'chip-paid' : '' }}" style="text-decoration:none;">
                    {{ $case->label() }} ({{ (int) ($counts[$case->value] ?? 0) }})
                </a>
            @endforeach
        </div>

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Kos</th>
                        <th>Paket</th>
                        <th>Nominal</th>
                        <th>Kanal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="mono" style="font-size:12px;">{{ $order->code }}</td>
                            <td>{{ $order->full_name }}</td>
                            <td class="note">{{ $order->email }}</td>
                            <td class="note">{{ $order->kost_name }}</td>
                            <td>{{ $order->plan_label }}</td>
                            <td class="mono">Rp{{ number_format($order->amount, 0, ',', '.') }}</td>
                            <td>{{ $order->paymentChannel?->label ?? $order->method ?? '—' }}</td>
                            <td>
                                <span class="chip {{ $order->status->value === 'approved' ? 'chip-paid' : '' }} {{ $order->status->value === 'rejected' ? 'chip-danger' : '' }}">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.orders.show', $order) }}" class="nav-link">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="note" style="padding:20px;">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px;">
            {{ $orders->links() }}
        </div>
    </div>
</x-layout>
