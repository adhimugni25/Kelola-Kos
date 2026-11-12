<div class="subnav">
    <a href="{{ route('admin.managers.index') }}" class="nav-link {{ request()->routeIs('admin.managers.*') ? 'active' : '' }}">Akun pengelola</a>
    <a href="{{ route('admin.channels.index') }}" class="nav-link {{ request()->routeIs('admin.channels.*') ? 'active' : '' }}">Kanal pembayaran</a>
    <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">Pesanan</a>
    <a href="{{ route('admin.kosts.index') }}" class="nav-link {{ request()->routeIs('admin.kosts.*') ? 'active' : '' }}">Kos &amp; langganan</a>
</div>
