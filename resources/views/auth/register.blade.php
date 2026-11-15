<x-layout title="Daftar — Kelola Kos">
    <div class="page-narrow">
        <div class="glass auth-card">
            <h1 class="page-title" style="font-size: 26px;">Daftar penghuni</h1>
            <p class="page-subtitle">Akun pengelola dibuat oleh pemilik sistem, bukan dari sini.</p>

            <form method="POST" action="{{ route('register.store') }}">
                @csrf

                <div class="field">
                    <label class="label" for="name">Nama lengkap</label>
                    <input class="input @error('name') is-invalid @enderror" id="name" name="name" type="text"
                        value="{{ old('name') }}" required autofocus autocomplete="name">
                    @error('name')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="email">Email</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email') }}" required autocomplete="email">
                    @error('email')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="password">Password</label>
                    <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password"
                        required autocomplete="new-password">
                    <p class="note" style="margin-top:6px;">Minimal 10 karakter, ada huruf dan angka.</p>
                    @error('password')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi password</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password"
                        required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
            </form>

            <p class="auth-footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </div>
</x-layout>
