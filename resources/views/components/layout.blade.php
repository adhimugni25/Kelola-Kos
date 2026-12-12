<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Kelola Kos' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const saved = localStorage.getItem('theme');
            const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    @php
        $usesDashboardRail = false;
        $usesGlobalMenuRail = false;
        $isAdminArea = false;
        $isManagerArea = false;
        $legacyRailKost = null;
    @endphp
    <header class="topbar">
        <a href="{{ route('home') }}" class="brand">Kelola<span>Kos</span></a>

        <nav class="nav" data-nav aria-label="Navigasi utama">
            <span class="nav-indicator" data-nav-indicator aria-hidden="true"></span>
            @auth
                @php
                    $homeUrl = auth()->user()->homeUrl();
                    $isAdminArea = auth()->user()->isSuperAdmin();
                    $isManagerArea = auth()->user()->isManager();
                    $usesDashboardRail = request()->routeIs('admin.dashboard', 'manage.dashboard', 'manage.kosts.show');
                    $usesGlobalMenuRail = ($isAdminArea || $isManagerArea) && ! $usesDashboardRail;
                    $legacyRailKost = request()->route('kost');
                @endphp
                @if (! $isAdminArea && ! $isManagerArea)
                    <a href="{{ $homeUrl }}" class="nav-link{{ url()->current() === $homeUrl ? ' is-active' : '' }}"@if (url()->current() === $homeUrl) aria-current="page"@endif>Dasbor</a>
                @endif
                @if (auth()->user()->isResident())
                    <a href="{{ route('resident.invoices.index') }}" class="nav-link{{ request()->routeIs('resident.invoices.*') ? ' is-active' : '' }}"@if (request()->routeIs('resident.invoices.*')) aria-current="page"@endif>Tagihan</a>
                @endif
                @if (auth()->check())
                    <div class="nav-account">
                        @if ($isAdminArea || $isManagerArea)
                            <a href="{{ route('password.edit') }}" class="nav-link{{ request()->routeIs('password.*') ? ' is-active' : '' }}"@if (request()->routeIs('password.*')) aria-current="page"@endif>Password</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;">Keluar</button>
                        </form>
                    </div>
                @endif
            @else
                <a href="{{ route('login') }}" class="nav-link{{ request()->routeIs('login') ? ' is-active' : '' }}"@if (request()->routeIs('login')) aria-current="page"@endif>Masuk</a>
                <a href="{{ route('register') }}" class="nav-link{{ request()->routeIs('register') ? ' is-active' : '' }}"@if (request()->routeIs('register')) aria-current="page"@endif>Daftar</a>
            @endauth

            <div class="nav-account">
                    <button type="button" class="theme-switch theme-switch-compact" data-theme-toggle role="switch" aria-checked="false" aria-label="Mode gelap">
                <span class="theme-switch-flip" aria-hidden="true">
                    <span class="theme-switch-flip-inner">
                        <span class="theme-switch-face theme-switch-face-sun">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4"></circle>
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                            </svg>
                        </span>
                        <span class="theme-switch-face theme-switch-face-moon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                        </span>
                    </span>
                </span>
                <svg class="theme-switch-icon theme-switch-icon-desktop theme-switch-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <svg class="theme-switch-icon theme-switch-icon-desktop theme-switch-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <span class="theme-switch-thumb" aria-hidden="true"></span>
                </button>
            </div>
            @if ($isAdminArea || $isManagerArea)
                <button type="button" class="rail-menu-toggle" data-rail-toggle aria-controls="dashboard-rail" aria-expanded="false" aria-label="Buka navigasi">
                    <span aria-hidden="true">☰</span>
                </button>
            @endif
        </nav>
    </header>

    @auth
        @if (auth()->user()->isResident())
            <nav class="resident-mobile-nav" aria-label="Navigasi utama penghuni">
                <a href="{{ route('resident.dashboard') }}" class="resident-mobile-nav-item {{ request()->routeIs('resident.dashboard') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.8 12 3l9 7.8v9.2a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.2Z" fill="currentColor"/></svg>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('resident.invoices.index') }}" class="resident-mobile-nav-item {{ request()->routeIs('resident.invoices.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12a2 2 0 0 1 2 2v14l-3-1.6L14 19l-2-1.6L10 19l-3-1.6L4 19V5a2 2 0 0 1 2-2Zm2 5h8M8 12h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Tagihan</span>
                </a>
                <a href="{{ route('home') }}" class="resident-mobile-nav-item">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8.5 8.5L12 20l-8.5-8.5L12 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8 12h8M12 8v8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>Cari kos</span>
                </a>
                <a href="{{ route('password.edit') }}" class="resident-mobile-nav-item {{ request()->routeIs('password.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M5 20c.7-3.3 3.2-5 7-5s6.3 1.7 7 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>Akun</span>
                </a>
            </nav>
        @endif
    @endauth

    <main>
        @if ($usesGlobalMenuRail)
            <div class="page">
                <div class="dash-shell">
                    @if ($isAdminArea)
                        @include('admin.partials.rail')
                    @elseif ($isManagerArea && $legacyRailKost)
                        @include('manage.partials.rail', ['kost' => $legacyRailKost])
                    @else
                        @include('manage.partials.rail', ['kosts' => auth()->user()->kosts])
                    @endif
                    <div class="rail-backdrop" data-rail-backdrop hidden></div>
                    <div class="dash-main">{{ $slot }}</div>
                </div>
            </div>
        @else
            {{ $slot }}
        @endif
    </main>
</body>
</html>
