<x-layout title="Kelola Kos — Cari kos">
    <div class="page">
        <section style="padding: 24px 0 32px;">
            <p class="note" style="margin:0 0 6px;">Mitra Kelola Kos</p>
            <h1 class="page-title">Kos yang memilih tampil</h1>
            <p class="page-subtitle">Lihat jenis kos, rentang harga, dan kamar yang masih kosong. Hanya kos yang membuka diri yang muncul di sini.</p>
        </section>

        <div class="grid-cards">
            @forelse ($kosts as $kost)
                @php
                    $min = $kost->rooms_min_price_monthly;
                    $max = $kost->rooms_max_price_monthly;
                @endphp

                <a class="glass stat" style="text-decoration:none;display:block;" href="{{ route('public.kosts.show', $kost) }}">
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                        <span class="chip">{{ $kost->gender_policy->label() }}</span>
                        <span class="note">{{ $kost->available_rooms_count }} kamar kosong</span>
                    </div>

                    <div style="font-size:19px;font-weight:600;margin-top:10px;">{{ $kost->name }}</div>
                    <div class="note" style="margin-top:4px;">{{ $kost->address }}</div>

                    <div class="stat-value" style="font-size:20px;margin-top:14px;">
                        @if ($min === null)
                            <span class="note">Belum ada kamar</span>
                        @elseif ((int) $min === (int) $max)
                            Rp{{ number_format($min, 0, ',', '.') }}
                        @else
                            Rp{{ number_format($min, 0, ',', '.') }} – Rp{{ number_format($max, 0, ',', '.') }}
                        @endif
                    </div>
                    <div class="note" style="margin-top:2px;">per bulan</div>
                </a>
            @empty
                <div class="glass" style="padding: 24px;">
                    <p class="note" style="margin:0;">Belum ada kos yang membuka halaman publik.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layout>
