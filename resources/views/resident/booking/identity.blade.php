<x-layout :title="'Pesan ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 0, 'room' => $room])

        @if ($errors->any())
            <p class="status booking-alert" role="alert">{{ $errors->first() }}</p>
        @endif

        <form class="booking-form" method="POST" action="{{ route('resident.book.identity.store', $kost) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="room_id" value="{{ $room->id }}">

            <section class="glass booking-selected-room" aria-label="Kamar yang dipilih">
                <div>
                    <span class="section-kicker">Kamar yang dipilih</span>
                    <strong>{{ $room->code }}</strong>
                    @if ($room->name)
                        <span>{{ $room->name }}</span>
                    @endif
                    <span>Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bulan</span>
                </div>
                <a href="{{ route('public.kosts.show', $kost) }}#rooms" class="btn btn-secondary btn-sm">Ganti kamar</a>
            </section>
            <section class="glass booking-panel" aria-labelledby="identity-title">
                <h2 class="booking-panel-title" id="identity-title">Data identitas penghuni</h2>
                <p class="booking-panel-note">Isi data sesuai dokumen identitas. Data ini digunakan untuk administrasi sewa.</p>

                <div class="booking-fields-grid">
                <div class="field booking-field">
                    <label class="label" for="full_name">Nama lengkap</label>
                    <input class="input @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                        value="{{ old('full_name', $identity['full_name'] ?? '') }}" required>
                    @error('full_name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field booking-field">
                    <label class="label" for="phone">Telepon</label>
                    <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone"
                        value="{{ old('phone', $identity['phone'] ?? '') }}" required>
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field booking-field">
                    <label class="label" for="email">Email tagihan</label>
                    <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email"
                        value="{{ old('email', $identity['email'] ?? '') }}" required>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                @foreach ($fields as $field)
                    <div class="field booking-field">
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
                </div>
            </section>
            <div class="booking-actions booking-actions-end">
                <button type="submit" class="btn btn-primary">Lanjut atur layanan</button>
            </div>
        </form>
    </div>
</x-layout>
