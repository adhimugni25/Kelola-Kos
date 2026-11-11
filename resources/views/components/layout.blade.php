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
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary" style="min-height:36px;padding:6px 14px;">Daftar</a>
            @endauth

            <button type="button" class="nav-link" data-theme-toggle aria-label="Ganti tema">Tema</button>
        </nav>
    </header>

    <main>
        {{ $slot }}
    </main>
</body>
</html>
