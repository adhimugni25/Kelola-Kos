<x-layout :title="'Pilih kamar — ' . $kost->name">
    <div class="page" style="max-width: 820px;">
        <h1 class="page-title">Pilih kamar</h1>
        <p class="page-subtitle">{{ $kost->name }}</p>

        @include('resident.booking.steps', ['current' => 1])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('resident.book.room.store', $kost) }}">
            @csrf

            @forelse ($rooms as $room)
                <label class="glass" style="display:block;padding:16px;margin-bottom:10px;cursor:pointer;">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:baseline;">
                        <span>
                            <input type="radio" name="room_id" value="{{ $room->id }}" @checked((int) old('room_id', $selectedRoomId) === $room->id)>
                            <span class="mono" style="font-weight:600;margin-left:6px;">{{ $room->code }}</span>
                            @if ($room->name)
                                <span class="note">· {{ $room->name }}</span>
                            @endif
                        </span>
                        <span class="mono" style="font-weight:600;">Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bulan</span>
                    </div>

                    @if ($room->facilities->isNotEmpty())
                        <p class="note" style="margin:8px 0 0;padding-left:22px;">
                            Termasuk: {{ $room->facilities->pluck('name')->join(', ') }}
                        </p>
                    @endif
                </label>
            @empty
                <div class="glass" style="padding:20px;">
                    <p class="note" style="margin:0;">Tidak ada kamar kosong saat ini.</p>
                </div>
            @endforelse

            @error('room_id') <p class="error">{{ $message }}</p> @enderror

            @if ($rooms->isNotEmpty())
                <button type="submit" class="btn btn-primary" style="margin-top:12px;">Lanjut pilih layanan</button>
            @endif
            <a href="{{ route('resident.book.identity', $kost) }}" class="btn btn-secondary" style="margin-top:12px;">Kembali</a>
        </form>
    </div>
</x-layout>
