@php
    $isEdit = $manager->exists;
@endphp

<x-layout :title="$isEdit ? 'Ubah akun pengelola' : 'Buat akun pengelola'">
    <div class="page">
        <h1 class="page-title">{{ $isEdit ? 'Ubah akun pengelola' : 'Buat akun pengelola' }}</h1>
        <p class="page-subtitle">Sandi hanya diisi saat membuat akun. Pengelola bisa menggantinya sendiri.</p>

        @include('admin.partials.nav')

        <div class="glass" style="padding: 24px; max-width: 640px;">
            <form method="POST" action="{{ $isEdit ? route('admin.managers.update', $manager) : route('admin.managers.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label class="label" for="name">Nama</label>
                    <input class="input @error('name') is-invalid @enderror" id="name" name="name"
                        value="{{ old('name', $manager->name) }}" required>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="email">Email</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email', $manager->email) }}" required>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                @unless ($isEdit)
                    <div class="field">
                        <label class="label" for="password">Sandi awal</label>
                        <input class="input @error('password') is-invalid @enderror" id="password" name="password"
                            type="password" required autocomplete="new-password">
                        <p class="note" style="margin-top:6px;">Minimal 10 karakter, ada huruf dan angka.</p>
                        @error('password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endunless

                <div class="field">
                    <label class="label">Kos yang boleh diurus</label>
                    @forelse ($kosts as $kost)
                        <label class="note" style="display:flex;gap:8px;align-items:center;margin-bottom:6px;">
                            <input type="checkbox" name="kosts[]" value="{{ $kost->id }}"
                                @checked(in_array($kost->id, old('kosts', $manager->kosts->pluck('id')->all()), false))>
                            {{ $kost->name }}
                        </label>
                    @empty
                        <p class="note">Belum ada kos. Pengelola bisa dihubungkan nanti.</p>
                    @endforelse
                    @error('kosts') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Buat akun' }}</button>
                <a href="{{ route('admin.managers.index') }}" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</x-layout>
