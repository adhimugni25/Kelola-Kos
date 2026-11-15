@php
    $isEdit = $room->exists;
    $facilityText = old('facilities', $room->facilities->pluck('name')->join("\n"));
@endphp

<x-layout :title="($isEdit ? 'Ubah kamar ' : 'Tambah kamar ') . $kost->name">
    <div class="page">
        <h1 class="page-title">{{ $isEdit ? 'Ubah kamar' : 'Tambah kamar' }}</h1>
        <p class="page-subtitle">{{ $kost->name }}</p>

        @include('manage.partials.nav', ['kost' => $kost])

        <div class="glass" style="padding: 24px; max-width: 720px;">
            <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('manage.kosts.rooms.update', [$kost, $room]) : route('manage.kosts.rooms.store', $kost) }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label class="label" for="code">Kode kamar</label>
                    <input class="input mono @error('code') is-invalid @enderror" id="code" name="code"
                        value="{{ old('code', $room->code) }}" placeholder="A1-1" required>
                    @error('code') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="name">Nama kamar (opsional)</label>
                    <input class="input" id="name" name="name" value="{{ old('name', $room->name) }}">
                </div>

                <div class="field">
                    <label class="label" for="price_monthly">Harga per bulan (Rp)</label>
                    <input class="input mono @error('price_monthly') is-invalid @enderror" id="price_monthly" name="price_monthly"
                        type="number" min="0" value="{{ old('price_monthly', $room->price_monthly) }}" required>
                    @error('price_monthly') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="status">Status</label>
                    <select class="input" id="status" name="status">
                        <option value="available" @selected(old('status', $room->status?->value ?? 'available') === 'available')>Kosong</option>
                        <option value="occupied" @selected(old('status', $room->status?->value) === 'occupied')>Terisi</option>
                        <option value="booked" @selected(old('status', $room->status?->value) === 'booked')>Dipesan</option>
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="facilities">Fasilitas kamar (satu per baris)</label>
                    <textarea class="input" id="facilities" name="facilities" rows="4" placeholder="AC&#10;Lemari">{{ $facilityText }}</textarea>
                    <p class="note" style="margin-top:6px;">Fasilitas ini sudah termasuk harga kamar, bukan tagihan terpisah.</p>
                </div>

                <div class="field">
                    <label class="label" for="description">Catatan</label>
                    <textarea class="input" id="description" name="description" rows="3">{{ old('description', $room->description) }}</textarea>
                </div>

                <div class="field">
                    <label class="label" for="image">Gambar kamar (opsional)</label>
                    <input class="input @error('image') is-invalid @enderror" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <p class="note" style="margin-top:6px;">Format JPG, PNG, atau WEBP. Maksimal 4 MB. Gambar akan ditampilkan dengan ukuran yang seragam.</p>
                    @error('image') <p class="error">{{ $message }}</p> @enderror
                    @if ($room->image_path)
                        <p class="note" style="margin-top:6px;">Gambar saat ini tersimpan. Unggah gambar baru untuk menggantinya.</p>
                        <label class="checkbox-row" style="margin-top:8px;">
                            <input type="checkbox" name="remove_image" value="1">
                            <span>Hapus gambar saat ini</span>
                        </label>
                    @endif
                </div>

                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah kamar' }}</button>
                <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</x-layout>
