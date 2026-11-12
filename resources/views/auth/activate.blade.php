<x-layout title="Aktivasi akun — Kelola Kos">
    <div class="page" style="max-width: 520px;">
        <h1 class="page-title">Aktivasi akun</h1>
        <p class="page-subtitle">Buat sandi untuk {{ $email }}. Setelah tersimpan, akun langsung aktif.</p>

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding:24px;">
            <form method="POST" action="{{ route('activation.update', $token) }}">
                @csrf

                <div class="field">
                    <label class="label" for="password">Sandi baru</label>
                    <input class="input @error('password') is-invalid @enderror" id="password" name="password"
                        type="password" required autocomplete="new-password">
                    <p class="note" style="margin:6px 0 0;">Minimal 10 karakter, ada huruf dan angka.</p>
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi sandi baru</label>
                    <input class="input" id="password_confirmation" name="password_confirmation"
                        type="password" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary">Aktifkan akun</button>
            </form>
        </div>
    </div>
</x-layout>
