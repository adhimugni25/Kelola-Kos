<x-layout title="Ubah Sandi — Kelola Kos">
    <div class="page-narrow">
        <div class="glass auth-card">
            <h1 class="page-title" style="font-size: 26px;">Ubah sandi</h1>
            <p class="page-subtitle">Sandi baru langsung berlaku setelah disimpan.</p>

            @if (session('status'))
                <p class="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="current_password">Sandi sekarang</label>
                    <input class="input @error('current_password') is-invalid @enderror" id="current_password"
                        name="current_password" type="password" required autocomplete="current-password">
                    @error('current_password')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="password">Sandi baru</label>
                    <input class="input @error('password') is-invalid @enderror" id="password" name="password" type="password"
                        required autocomplete="new-password">
                    <p class="note" style="margin-top:6px;">Minimal 10 karakter, ada huruf dan angka.</p>
                    @error('password')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi sandi baru</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password"
                        required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan sandi</button>
            </form>
        </div>
    </div>
</x-layout>
