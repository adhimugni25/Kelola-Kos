@php
    $isEdit = $channel->exists;
@endphp

<x-layout :title="$isEdit ? 'Ubah kanal bayar' : 'Tambah kanal bayar'">
    <div class="page">
        <h1 class="page-title">{{ $isEdit ? 'Ubah kanal bayar' : 'Tambah kanal bayar' }}</h1>
        <p class="page-subtitle">{{ $kost->name }}. Penghuni akan melihat kanal aktif saat membayar tagihan.</p>

        @include('manage.partials.nav', ['kost' => $kost])

        <div class="glass" style="padding: 24px; max-width: 640px;">
            <form method="POST" enctype="multipart/form-data"
                action="{{ $isEdit ? route('manage.kosts.channels.update', [$kost, $channel]) : route('manage.kosts.channels.store', $kost) }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label class="label" for="type">Jenis kanal</label>
                    <select class="input @error('type') is-invalid @enderror" id="type" name="type" required>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type', $channel->type?->value) === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('type') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="label">Nama kanal</label>
                    <input class="input @error('label') is-invalid @enderror" id="label" name="label"
                        value="{{ old('label', $channel->label) }}" required>
                    @error('label') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="provider">Penyedia</label>
                    <input class="input @error('provider') is-invalid @enderror" id="provider" name="provider"
                        value="{{ old('provider', $channel->provider) }}" placeholder="BRI, DANA, GoPay, QRIS">
                    @error('provider') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="account_name">Nama pemilik rekening</label>
                    <input class="input @error('account_name') is-invalid @enderror" id="account_name" name="account_name"
                        value="{{ old('account_name', $channel->account_name) }}">
                    @error('account_name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="account_number">Nomor rekening / akun</label>
                    <input class="input @error('account_number') is-invalid @enderror" id="account_number"
                        name="account_number" value="{{ old('account_number', $channel->account_number) }}">
                    @error('account_number') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="instructions">Instruksi pembayaran</label>
                    <textarea class="input @error('instructions') is-invalid @enderror" id="instructions"
                        name="instructions" rows="4">{{ old('instructions', $channel->instructions) }}</textarea>
                    @error('instructions') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="qr">Gambar QRIS</label>
                    <input class="input @error('qr') is-invalid @enderror" id="qr" name="qr" type="file"
                        accept="image/jpeg,image/png">
                    <p class="note" style="margin:6px 0 0;">Opsional, maksimal 2 MB. Unggah ulang untuk mengganti gambar lama.</p>
                    @error('qr') <p class="error">{{ $message }}</p> @enderror

                    @if ($channel->qr_path && $channel->qrDataUri())
                        <img src="{{ $channel->qrDataUri() }}" alt="QRIS {{ $channel->label }}"
                            style="background:#fff;border-radius:12px;margin-top:12px;max-width:180px;padding:8px;">
                    @endif
                </div>

                <div class="field">
                    <label class="label" for="sort_order">Urutan tampil</label>
                    <input class="input @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order"
                        type="number" min="0" max="999" value="{{ old('sort_order', $channel->sort_order) }}">
                    @error('sort_order') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" style="display:flex;align-items:center;gap:8px;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $channel->is_active))>
                        Aktifkan kanal ini
                    </label>
                    @error('is_active') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah kanal' }}</button>
                    <a href="{{ route('manage.kosts.channels.index', $kost) }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-layout>
