<x-layout :title="'Pilih kamar — ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 1])

        @if ($errors->any())
            <p class="status booking-alert" role="alert">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('resident.book.room.store', $kost) }}" class="booking-form">
            @csrf

            <div class="room-selection-grid booking-room-grid">
            @forelse ($rooms as $room)
                <label class="glass room-selection-card">
                    <div class="room-image-frame">
                        @if ($room->image_path && Storage::disk('local')->exists($room->image_path))
                            <img src="{{ route('rooms.image', $room) }}" alt="Gambar kamar {{ $room->code }}" class="room-image">
                        @else
                            <div class="room-image-placeholder" role="img" aria-label="Kamar {{ $room->code }} belum memiliki gambar">
                                Kamar {{ $room->code }} belum memiliki gambar
                            </div>
                        @endif
                    </div>
                    <div class="room-selection-content">
                        <div class="room-selection-header">
                            <span class="room-selection-title">
                            <input type="radio" name="room_id" value="{{ $room->id }}" @checked((int) old('room_id', $selectedRoomId) === $room->id)>
                            <span class="mono">{{ $room->code }}</span>
                            @if ($room->name)
                                <span class="note">{{ $room->name }}</span>
                            @endif
                            </span>
                            <span class="room-selection-price">Rp{{ number_format($room->price_monthly, 0, ',', '.') }}<small>/ bulan</small></span>
                        </div>
                    </div>

                    @if ($room->facilities->isNotEmpty())
                        <p class="note" style="margin:8px 0 0;padding-left:22px;">
                            Termasuk: {{ $room->facilities->pluck('name')->join(', ') }}
                        </p>
                    @endif
                </label>
            @empty
                <div class="glass room-selection-empty">
                    <p class="note" style="margin:0;">Tidak ada kamar kosong saat ini.</p>
                </div>
            @endforelse
            </div>

            @error('room_id') <p class="error">{{ $message }}</p> @enderror

            @if ($rooms->isNotEmpty())
                <div class="booking-actions booking-actions-between">
                    <a href="{{ route('resident.book.identity', $kost) }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Lanjut pilih layanan</button>
                </div>
            @endif
            @if ($rooms->isEmpty())
                <a href="{{ route('resident.book.identity', $kost) }}" class="btn btn-secondary">Kembali</a>
            @endif
        </form>
    </div>
</x-layout>
