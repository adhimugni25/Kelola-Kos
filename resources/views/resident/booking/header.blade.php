@php
    $current = $current ?? 0;
    $room = $room ?? null;
    $gender = $kost->gender_policy;
@endphp

<div class="booking-head">
    <a href="{{ route('public.kosts.show', $kost) }}" class="booking-back">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5"></path>
            <path d="m12 19-7-7 7-7"></path>
        </svg>
        Kembali ke detail kos
    </a>

    <nav class="booking-crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('public.kosts.show', $kost) }}">Detail kos</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Pemesanan</span>
    </nav>

    <div class="booking-title-row">
        <div>
            <h1 class="booking-title">Formulir Pemesanan Kamar</h1>
            <p class="booking-subtitle">
                <span>{{ $kost->name }}</span>
                @if ($room)
                    <span class="booking-dot" aria-hidden="true">·</span>
                    <span>Kamar <span class="mono">{{ $room->code }}</span></span>
                @endif
                @if ($gender)
                    <span class="booking-chip">{{ $gender->label() }}</span>
                @endif
            </p>
        </div>
    </div>
</div>

@include('resident.booking.steps', ['current' => $current])
