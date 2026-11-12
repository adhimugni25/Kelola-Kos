<x-layout :title="$kost->name . ' — Kelola Kos'">
    <div class="page">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <p class="note" style="margin:0 0 4px;">{{ $kost->gender_policy->label() }} · {{ $kost->is_public ? 'Tampil publik' : 'Tidak tampil publik' }}</p>
                <h1 class="page-title">{{ $kost->name }}</h1>
                <p class="page-subtitle">{{ $kost->address }}</p>
            </div>
            <a href="{{ route('manage.kosts.edit', $kost) }}" class="btn btn-secondary">Ubah data kos</a>
        </div>

        @include('manage.partials.nav', ['kost' => $kost])

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="grid-cards">
            <div class="glass stat">
                <div class="stat-label">Kamar</div>
                <div class="stat-value">{{ $kost->rooms_count }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Kamar terisi</div>
                <div class="stat-value">{{ $kost->occupied_rooms_count }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Tagihan belum lunas</div>
                <div class="stat-value">{{ $unpaidInvoices }}</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Menunggu tinjauan</div>
                <div class="stat-value">{{ $pendingPayments }}</div>
            </div>
        </div>

        <div class="glass" style="padding:20px;margin-bottom:16px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;">
            <div>
                <h2 style="font-size:18px;margin:0 0 6px;">Langganan</h2>

                @if ($subscription)
                    <p class="note" style="margin:0;">
                        Aktif sampai {{ $subscription->ends_on->format('d/m/Y') }}
                    </p>
                @elseif ($latestSubscription)
                    <p class="note" style="margin:0;">
                        Langganan berakhir pada {{ $latestSubscription->ends_on->format('d/m/Y') }}.
                        Hubungi pemilik sistem untuk perpanjangan.
                    </p>
                @else
                    <p class="note" style="margin:0;">Belum ada langganan aktif.</p>
                @endif
            </div>

            @if ($subscription && $subscription->ends_on->lte(today()->addDays(30)))
                <span class="chip chip-danger">Segera berakhir</span>
            @elseif (! $subscription && $latestSubscription)
                <span class="chip chip-danger">Langganan berakhir</span>
            @endif
        </div>

        <div class="glass" style="padding: 20px;">
            <h2 style="font-size:18px;margin:0 0 8px;">Langkah berikutnya</h2>
            <p class="note">Tambahkan kamar beserta harga dan fasilitasnya. Tagihan pertama dibuat otomatis saat penghuni menyelesaikan pemesanan.</p>
            <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="btn btn-primary" style="margin-top:12px;">Kelola kamar</a>
            <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="btn btn-secondary" style="margin-top:12px;">Tinjau pembayaran</a>
        </div>
    </div>
</x-layout>
