<x-layout title="Beranda Penghuni — Kelola Kos">
    <div class="page">
        <h1 class="page-title">Halo, {{ auth()->user()->name }}</h1>
        <p class="page-subtitle">Sewa, tagihan, dan langganan pribadimu.</p>

        <div class="grid-cards">
            <div class="glass stat">
                <div class="stat-label">Sewa aktif</div>
                <div class="stat-value">—</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Tagihan bulan ini</div>
                <div class="stat-value">—</div>
            </div>
            <div class="glass stat">
                <div class="stat-label">Langganan aktif</div>
                <div class="stat-value">—</div>
            </div>
        </div>

        <div class="glass" style="padding: 20px;">
            <p class="note">Pemesanan kamar dan tagihan dikerjakan pada fase berikutnya.</p>
        </div>
    </div>
</x-layout>
