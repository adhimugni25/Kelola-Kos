<x-layout :title="'Ubah ' . $kost->name">
    <div class="page">
        <h1 class="page-title">Ubah data kos</h1>
        <p class="page-subtitle">Nama, alamat, jenis, dan rekening tujuan pembayaran.</p>

        @include('manage.partials.nav', ['kost' => $kost])

        <div class="glass" style="padding: 24px; max-width: 720px;">
            <form method="POST" action="{{ route('manage.kosts.update', $kost) }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label class="label" for="name">Nama kos</label>
                    <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $kost->name) }}" required>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="address">Alamat</label>
                    <textarea class="input @error('address') is-invalid @enderror" id="address" name="address" rows="3" required>{{ old('address', $kost->address) }}</textarea>
                    @error('address') <p class="error">{{ $message }}</p> @enderror
                </div>

                <x-location-picker :latitude="$kost->latitude" :longitude="$kost->longitude" />

                <div class="field">
                    <label class="label" for="description">Deskripsi</label>
                    <textarea class="input" id="description" name="description" rows="4">{{ old('description', $kost->description) }}</textarea>
                    @error('description') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="gender_policy">Jenis kos</label>
                    <select class="input" id="gender_policy" name="gender_policy">
                        <option value="female" @selected(old('gender_policy', $kost->gender_policy->value) === 'female')>Khusus putri</option>
                        <option value="male" @selected(old('gender_policy', $kost->gender_policy->value) === 'male')>Khusus putra</option>
                        <option value="mixed" @selected(old('gender_policy', $kost->gender_policy->value) === 'mixed')>Campur</option>
                    </select>
                    @error('gender_policy') <p class="error">{{ $message }}</p> @enderror
                </div>

                <label class="note" style="display:flex;gap:8px;align-items:center;margin-bottom:20px;">
                    <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $kost->is_public))>
                    Tampilkan di halaman publik
                </label>

                <h2 style="font-size:18px;margin:0 0 12px;">Rekening pembayaran</h2>

                <div class="field">
                    <label class="label" for="bank_name">Bank</label>
                    <input class="input" id="bank_name" name="bank_name" value="{{ old('bank_name', $kost->bank_name) }}" placeholder="BRI">
                </div>

                <div class="field">
                    <label class="label" for="bank_account_name">Atas nama</label>
                    <input class="input" id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $kost->bank_account_name) }}">
                </div>

                <div class="field">
                    <label class="label" for="bank_account_number">Nomor rekening</label>
                    <input class="input mono" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $kost->bank_account_number) }}">
                </div>

                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            </form>
        </div>
    </div>
</x-layout>
