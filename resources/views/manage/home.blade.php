<x-layout title="Kelola Kos">
    <div class="page">
        @if ($kosts->isEmpty())
            <h1 class="page-title">Tambah kos pertama</h1>
            <p class="page-subtitle">Kos ini akan terhubung ke akunmu. Data kamar dan tagihan hanya bisa dibuka olehmu.</p>

            <div class="glass" style="padding: 24px; max-width: 640px;">
                <form method="POST" action="{{ route('manage.kosts.store') }}">
                    @csrf

                    <div class="field">
                        <label class="label" for="name">Nama kos</label>
                        <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="address">Alamat</label>
                        <textarea class="input @error('address') is-invalid @enderror" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                        @error('address') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="gender_policy">Jenis kos</label>
                        <select class="input" id="gender_policy" name="gender_policy">
                            <option value="female" @selected(old('gender_policy') === 'female')>Khusus putri</option>
                            <option value="male" @selected(old('gender_policy') === 'male')>Khusus putra</option>
                            <option value="mixed" @selected(old('gender_policy', 'mixed') === 'mixed')>Campur</option>
                        </select>
                        @error('gender_policy') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <label class="note" style="display:flex;gap:8px;align-items:center;margin-bottom:16px;">
                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public'))>
                        Tampilkan di halaman publik
                    </label>

                    <button type="submit" class="btn btn-primary">Buat kos</button>
                </form>
            </div>
        @else
            <h1 class="page-title">Pilih kos</h1>
            <p class="page-subtitle">Kamu mengelola lebih dari satu kos. Pilih yang ingin dibuka.</p>

            <div class="grid-cards">
                @foreach ($kosts as $kost)
                    <a class="glass stat" style="text-decoration:none;display:block;" href="{{ route('manage.kosts.show', $kost) }}">
                        <div class="stat-label">{{ $kost->gender_policy->label() }}</div>
                        <div style="font-size:18px;font-weight:600;margin-top:6px;">{{ $kost->name }}</div>
                        <div class="note" style="margin-top:6px;">{{ $kost->address }}</div>
                        <div class="note" style="margin-top:8px;">
                            @if ($subscription = $kost->currentSubscription())
                                Aktif sampai {{ $subscription->ends_on->format('d/m/Y') }}
                            @else
                                Belum ada langganan
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <a href="{{ route('manage.dashboard') }}" class="note">Muat ulang daftar</a>
        @endif
    </div>
</x-layout>
