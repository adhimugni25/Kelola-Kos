<div class="subnav">
    <a href="{{ route('manage.kosts.show', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.show') ? 'active' : '' }}">Ringkasan</a>
    <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.rooms.*') ? 'active' : '' }}">Kamar</a>
    <a href="{{ route('manage.kosts.facilities.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.facilities.*', 'manage.kosts.services.*') ? 'active' : '' }}">Fasilitas</a>
    <a href="{{ route('manage.kosts.fields.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.fields.*') ? 'active' : '' }}">Form Penghuni</a>
    <a href="{{ route('manage.kosts.payments.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.payments.*') ? 'active' : '' }}">Pembayaran</a>
    <a href="{{ route('manage.kosts.channels.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.channels.*') ? 'active' : '' }}">Kanal Bayar</a>
    <a href="{{ route('manage.kosts.scan.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.scan.*') ? 'active' : '' }}">Scan QR</a>
    <a href="{{ route('manage.kosts.imports.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.imports.*') ? 'active' : '' }}">Impor</a>
    <a href="{{ route('manage.kosts.reports.index', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.reports.*') ? 'active' : '' }}">Laporan</a>
    <a href="{{ route('manage.kosts.edit', $kost) }}" class="nav-link {{ request()->routeIs('manage.kosts.edit') ? 'active' : '' }}">Data Kos</a>
</div>
