<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Kelola Kos' }}</title>

    <script>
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
    <header class="topbar">
        <a href="{{ route('home') }}" class="brand">Kelola<span>Kos</span></a>

        <nav class="nav">
            @auth
                <a href="{{ auth()->user()->homeUrl() }}" class="nav-link">Dasbor</a>
                @if (auth()->user()->isResident())
                    <a href="{{ route('resident.invoices.index') }}" class="nav-link">Tagihan</a>
                @endif
                <a href="{{ route('password.edit') }}" class="nav-link">Ubah Sandi</a>
                @if (auth()->user()->isSuperAdmin())
                    @php($submittedOrders = \App\Models\PlanOrder::query()
                        ->where('status', \App\Enums\PlanOrderStatus::Submitted->value)
                        ->count())
                    <a href="{{ route('admin.orders.index', ['status' => 'submitted']) }}" class="nav-link">
                        Pesanan
                        @if ($submittedOrders > 0)
                            <span class="chip chip-paid">{{ $submittedOrders }}</span>
                        @endif
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary" style="min-height:36px;padding:6px 14px;">Daftar</a>
            @endauth

            <button type="button" class="theme-switch" data-theme-toggle role="switch" aria-checked="false" aria-label="Mode gelap">
                <svg class="theme-switch-icon theme-switch-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <svg class="theme-switch-icon theme-switch-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <span class="theme-switch-thumb" aria-hidden="true"></span>
            </button>
        </nav>
    </header>

    <main>
        {{ $slot }}
    </main>
</body>
</html>
