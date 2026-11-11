<x-layout :title="'Pesan ' . $kost->name">
    <div class="page" style="max-width: 820px;">
        <p style="margin:0 0 12px;">
            <a href="{{ route('public.kosts.show', $kost) }}" class="note" style="text-decoration:none;">&larr; Kembali ke detail kos</a>
        </p>

        <h1 class="page-title">Pesan kamar</h1>
        <p class="page-subtitle">{{ $kost->name }} · identitas penghuni</p>

        @include('resident.booking.steps', ['current' => 0])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 24px;">
            <form method="POST" action="{{ route('resident.book.identity.store', $kost) }}" enctype="multipart/form-data">
                @csrf

                <div class="field">
                    <label class="label" for="full_name">Nama lengkap</label>
                    <input class="input @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                        value="{{ old('full_name', $identity['full_name'] ?? '') }}" required>
                    @error('full_name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="phone">Telepon</label>
                    <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone"
                        value="{{ old('phone', $identity['phone'] ?? '') }}" required>
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="email">Email tagihan</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email', $identity['email'] ?? '') }}" required>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                @foreach ($fields as $field)
                    <div class="field">
                        <label class="label" for="field-{{ $field->id }}">
                            {{ $field->label }}
                            @if ($field->is_required)
                                <span class="note">(wajib)</span>
                            @endif
                        </label>

                        @if ($field->type->value === 'file')
                            <input class="input" id="field-{{ $field->id }}" name="fields[{{ $field->id }}]" type="file"
                                accept=".jpg,.jpeg,.png,.pdf">
                            @if (! empty($identity['fields'][$field->id] ?? null))
                                <p class="note" style="margin-top:6px;">Berkas sudah diunggah. Pilih file baru untuk menggantinya.</p>
                            @endif
                        @else
                            <input class="input" id="field-{{ $field->id }}" name="fields[{{ $field->id }}]" type="text"
                                value="{{ old('fields.'.$field->id, $identity['fields'][$field->id] ?? '') }}">
                        @endif

                        @error('fields.'.$field->id) <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                <button type="submit" class="btn btn-primary">Lanjut pilih kamar</button>
            </form>
        </div>
    </div>
</x-layout>
