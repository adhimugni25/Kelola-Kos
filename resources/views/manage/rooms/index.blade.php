<x-layout :title="'Kamar ' . $kost->name">
    <div class="page">
        <x-menu-shell title="Kamar" subtitle="Kode kamar disimpan persis seperti yang kamu tulis.">
            <x-slot:actions>
                <a href="{{ route('manage.kosts.rooms.bulk-create', $kost) }}" class="btn">Buat kamar massal</a>
                <a href="{{ route('manage.kosts.rooms.create', $kost) }}" class="btn btn-primary">Tambah kamar</a>
            </x-slot:actions>

        <x-menu-toolbar :placeholder="__('Cari kode atau nama kamar')" :search="$search" :reset-url="route('manage.kosts.rooms.index', $kost)">
            <x-slot:filters>
                <label class="menu-filter">
                    <span>Status kamar</span>
                    <select name="status">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\RoomStatus::cases() as $roomStatus)
                            <option value="{{ $roomStatus->value }}" @selected($status === $roomStatus->value)>{{ $roomStatus->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </x-slot:filters>
        </x-menu-toolbar>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="status" role="status" style="border-color: var(--danger); color: var(--danger);">{{ session('warning') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <ul class="room-mobile-list" aria-label="Daftar kamar">
            @forelse ($rooms as $room)
                <li class="glass room-mobile-card">
                    <div class="room-mobile-card-heading">
                        <h2 class="room-mobile-card-title">Kamar {{ $room->code }}</h2>
                        <span class="chip">{{ $room->status->label() }}</span>
                    </div>
                    <dl class="room-mobile-card-details">
                        <div>
                            <dt>Harga per bulan</dt>
                            <dd class="mono">Rp{{ number_format($room->price_monthly, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt>Fasilitas</dt>
                            <dd>{{ $room->facilities->pluck('name')->join(', ') ?: 'Belum ada fasilitas' }}</dd>
                        </div>
                    </dl>
                    <div class="room-mobile-card-actions">
                        <a href="{{ route('manage.kosts.rooms.edit', [$kost, $room]) }}" class="btn btn-secondary btn-sm">Ubah kamar</a>
                        <form method="POST" action="{{ route('manage.kosts.rooms.destroy', [$kost, $room]) }}" onsubmit="return confirm('Hapus kamar ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-secondary btn-sm room-mobile-delete">Hapus kamar</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="glass room-mobile-empty">Belum ada kamar. Tambahkan yang pertama.</li>
            @endforelse
        </ul>

        <div class="glass room-desktop-table" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Harga / bulan</th>
                        <th>Status</th>
                        <th>Fasilitas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr>
                            <td class="mono">{{ $room->code }}</td>
                            <td class="mono">Rp{{ number_format($room->price_monthly, 0, ',', '.') }}</td>
                            <td>{{ $room->status->label() }}</td>
                            <td class="note">{{ $room->facilities->pluck('name')->join(', ') ?: '—' }}</td>
                            <td class="actions">
                                <a href="{{ route('manage.kosts.rooms.edit', [$kost, $room]) }}" class="nav-link">Ubah</a>
                                <form method="POST" action="{{ route('manage.kosts.rooms.destroy', [$kost, $room]) }}" onsubmit="return confirm('Hapus kamar ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;color:var(--danger);">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note" style="padding:20px;">Belum ada kamar. Tambahkan yang pertama.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-menu-pagination :paginator="$rooms" />
        </x-menu-shell>
    </div>
</x-layout>
