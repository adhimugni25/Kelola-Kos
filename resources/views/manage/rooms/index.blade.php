<x-layout :title="'Kamar ' . $kost->name">
    <div class="page">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Kamar</h1>
                <p class="page-subtitle">Kode kamar disimpan persis seperti yang kamu tulis.</p>
            </div>
            <a href="{{ route('manage.kosts.rooms.create', $kost) }}" class="btn btn-primary">Tambah kamar</a>
        </div>

        @include('manage.partials.nav', ['kost' => $kost])

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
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
    </div>
</x-layout>
