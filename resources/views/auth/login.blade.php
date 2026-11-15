<x-layout title="Masuk — Kelola Kos">
    <div class="page-narrow">
        <div class="glass auth-card">
            <h1 class="page-title" style="font-size: 26px;">Masuk</h1>
            <p class="page-subtitle">Satu pintu untuk pengelola dan penghuni.</p>

            <form method="POST" action="{{ route('login.store') }}">
                @csrf

                <div class="field">
                    <label class="label" for="email">Email</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email') }}" required autofocus autocomplete="email">
                    @error('email')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="password">Password</label>
                    <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password"
                        required autocomplete="current-password">
                    @error('password')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="note" style="display:flex;gap:8px;align-items:center;margin-bottom:16px;">
                    <input type="checkbox" name="remember" value="1">
                    Ingat saya
                </label>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="auth-footer">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai penghuni</a></p>
        </div>
    </div>
</x-layout>
