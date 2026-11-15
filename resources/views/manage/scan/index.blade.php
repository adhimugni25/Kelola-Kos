<x-layout :title="'Scan QR ' . $kost->name">
    <div class="page" style="max-width: 720px;">
        <h1 class="page-title">Scan QR bukti</h1>
        <p class="page-subtitle">Scan QR bukti pembayaran dengan kamera atau tempel URL secara manual. Sistem tetap menghitung ulang tanda HMAC sebelum menampilkan data.</p>

        @include('manage.partials.nav', ['kost' => $kost])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass qr-scanner-card" data-qr-scanner style="padding: 24px;">
            <div id="qr-reader" class="qr-scanner-reader" data-qr-reader aria-label="Pratinjau kamera untuk scan QR"></div>
            <div class="qr-scanner-controls">
                <button type="button" class="btn btn-secondary" data-qr-start>Buka kamera</button>
                <button type="button" class="btn btn-secondary" data-qr-stop hidden>Hentikan kamera</button>
            </div>
            <p class="status qr-scanner-status" data-qr-status role="status" aria-live="polite">Kamera belum aktif. Anda tetap bisa memasukkan URL QR secara manual.</p>

            <form method="POST" action="{{ route('manage.kosts.scan.store', $kost) }}">
                @csrf

                <div class="field">
                    <label class="label" for="code">Isi QR / URL bukti</label>
                    <input class="input mono @error('code') is-invalid @enderror" id="code" name="code"
                        value="{{ old('code') }}" placeholder="http://localhost:8000/bukti/..." required
                        autocomplete="off" inputmode="url">
                    <p class="note" style="margin-top:6px;">
                        Tanda salah atau bukti kos lain akan ditolak tanpa menampilkan transaksi.
                    </p>
                    @error('code') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Periksa bukti</button>
            </form>
        </div>
    </div>
</x-layout>
