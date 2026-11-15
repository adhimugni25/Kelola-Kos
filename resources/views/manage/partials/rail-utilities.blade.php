<div class="dash-rail-utilities" aria-label="Akun dan preferensi">
    <a href="{{ route('password.edit') }}" class="dash-rail-link {{ request()->routeIs('password.*') ? 'is-active' : '' }}" @if (request()->routeIs('password.*')) aria-current="page" @endif title="Password" aria-label="Password">
        <span aria-hidden="true">⌘</span>
        <span>Password</span>
    </a>
    <button type="button" class="theme-switch" data-theme-toggle role="switch" aria-checked="false" aria-label="Mode gelap">
        <svg class="theme-switch-icon theme-switch-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41-1.41"></path>
        </svg>
        <svg class="theme-switch-icon theme-switch-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
        <span class="theme-switch-thumb" aria-hidden="true"></span>
        <span>Tema</span>
    </button>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="dash-rail-link" title="Keluar" aria-label="Keluar">
            <span aria-hidden="true">↪</span>
            <span>Keluar</span>
        </button>
    </form>
</div>
