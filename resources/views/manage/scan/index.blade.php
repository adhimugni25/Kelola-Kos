<x-layout :title="'Scan QR ' . $kost->name">
    <div class="page" style="max-width: 720px;">
        <h1 class="page-title">Scan QR bukti</h1>
        <p class="page-subtitle">Tempel isi QR dari bukti pembayaran. Sistem menghitung ulang tanda HMAC sebelum menampilkan data.</p>

        @include('manage.partials.nav', ['kost' => $kost])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 24px;">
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
