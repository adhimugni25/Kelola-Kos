<aside id="dashboard-rail" class="dash-rail" data-dashboard-rail aria-label="Navigasi admin" tabindex="-1">
    <button type="button" class="dash-rail-close" data-rail-close aria-label="Tutup navigasi">×</button>
    <a href="{{ route('admin.dashboard') }}" class="dash-rail-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif title="Ringkasan" aria-label="Ringkasan">
            <x-dash-icon name="grid" />
            <span class="dash-rail-label">Ringkasan</span>
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'submitted']) }}" class="dash-rail-link {{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif title="Pesanan" aria-label="Pesanan">
            <x-dash-icon name="orders" />
            <span class="dash-rail-label">Pesanan</span>
    </a>
    <a href="{{ route('admin.kosts.index') }}" class="dash-rail-link {{ request()->routeIs('admin.kosts.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.kosts.*')) aria-current="page" @endif title="Kos dan langganan" aria-label="Kos dan langganan">
            <x-dash-icon name="building" />
            <span class="dash-rail-label">Kos dan langganan</span>
    </a>
    <a href="{{ route('admin.managers.index') }}" class="dash-rail-link {{ request()->routeIs('admin.managers.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.managers.*')) aria-current="page" @endif title="Akun pengelola" aria-label="Akun pengelola">
            <x-dash-icon name="users" />
            <span class="dash-rail-label">Akun pengelola</span>
    </a>
    <a href="{{ route('admin.channels.index') }}" class="dash-rail-link {{ request()->routeIs('admin.channels.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.channels.*')) aria-current="page" @endif title="Kanal pembayaran" aria-label="Kanal pembayaran">
            <x-dash-icon name="card" />
            <span class="dash-rail-label">Kanal pembayaran</span>
    </a>

</aside>
