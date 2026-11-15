@if (isset($kosts))
    <aside id="dashboard-rail" class="dash-rail" data-dashboard-rail aria-label="Navigasi dasbor" tabindex="-1">
        <button type="button" class="dash-rail-close" data-rail-close aria-label="Tutup navigasi">×</button>
        <a href="{{ route('manage.dashboard') }}" class="dash-rail-link {{ request()->routeIs('manage.dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('manage.dashboard')) aria-current="page" @endif title="Dasbor" aria-label="Dasbor">
            <x-dash-icon name="grid" />
            <span class="dash-rail-label">Dasbor</span>
        </a>
        @foreach ($kosts as $managedKost)
            <a href="{{ route('manage.kosts.show', $managedKost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.show') && request()->route('kost')?->is($managedKost) ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.show') && request()->route('kost')?->is($managedKost)) aria-current="page" @endif title="{{ $managedKost->name }}" aria-label="Buka {{ $managedKost->name }}">
                <x-dash-icon name="building" />
                <span class="dash-rail-label">{{ $managedKost->name }}</span>
            </a>
        @endforeach
    </aside>
@elseif (isset($kost))
    <aside id="dashboard-rail" class="dash-rail" data-dashboard-rail aria-label="Navigasi kos" tabindex="-1">
        <button type="button" class="dash-rail-close" data-rail-close aria-label="Tutup navigasi">×</button>
        <a href="{{ route('manage.kosts.show', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.show') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.show')) aria-current="page" @endif title="Ringkasan" aria-label="Ringkasan kos">
            <x-dash-icon name="grid" />
            <span class="dash-rail-label">Ringkasan</span>
        </a>
        <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.rooms.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.rooms.*')) aria-current="page" @endif title="Kamar" aria-label="Kamar">
            <x-dash-icon name="room" />
            <span class="dash-rail-label">Kamar</span>
        </a>
        <a href="{{ route('manage.kosts.facilities.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.facilities.*', 'manage.kosts.services.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.facilities.*', 'manage.kosts.services.*')) aria-current="page" @endif title="Fasilitas" aria-label="Fasilitas">
            <x-dash-icon name="sparkles" />
            <span class="dash-rail-label">Fasilitas</span>
        </a>
        <a href="{{ route('manage.kosts.fields.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.fields.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.fields.*')) aria-current="page" @endif title="Form penghuni" aria-label="Form penghuni">
            <x-dash-icon name="clipboard" />
            <span class="dash-rail-label">Form penghuni</span>
        </a>
        <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.payments.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.payments.*')) aria-current="page" @endif title="Pembayaran" aria-label="Pembayaran">
            <x-dash-icon name="wallet" />
            <span class="dash-rail-label">Pembayaran</span>
        </a>
        <a href="{{ route('manage.kosts.channels.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.channels.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.channels.*')) aria-current="page" @endif title="Kanal bayar" aria-label="Kanal bayar">
            <x-dash-icon name="card" />
            <span class="dash-rail-label">Kanal bayar</span>
        </a>
        <a href="{{ route('manage.kosts.scan.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.scan.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.scan.*')) aria-current="page" @endif title="Scan QR" aria-label="Scan QR">
            <x-dash-icon name="qr" />
            <span class="dash-rail-label">Scan QR</span>
        </a>
        <a href="{{ route('manage.kosts.imports.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.imports.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.imports.*')) aria-current="page" @endif title="Impor" aria-label="Impor">
            <x-dash-icon name="upload" />
            <span class="dash-rail-label">Impor</span>
        </a>
        <a href="{{ route('manage.kosts.reports.index', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.reports.*') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.reports.*')) aria-current="page" @endif title="Laporan" aria-label="Laporan">
            <x-dash-icon name="chart" />
            <span class="dash-rail-label">Laporan</span>
        </a>
        <a href="{{ route('manage.kosts.edit', $kost) }}" class="dash-rail-link {{ request()->routeIs('manage.kosts.edit') ? 'is-active' : '' }}" @if (request()->routeIs('manage.kosts.edit')) aria-current="page" @endif title="Data kos" aria-label="Data kos">
            <x-dash-icon name="edit" />
            <span class="dash-rail-label">Data kos</span>
        </a>
    </aside>
@endif
