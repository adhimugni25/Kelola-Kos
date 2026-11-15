<x-layout title="Kanal Pembayaran — Kelola Kos">
    <div class="page">
        <x-menu-shell title="Kanal pembayaran" subtitle="Kanal ini dipakai untuk pembayaran pesanan langganan. Kanal milik kos diatur pengelola masing-masing.">
            <x-slot:actions>
                <a href="{{ route('admin.channels.create') }}" class="btn btn-primary">Tambah kanal</a>
            </x-slot:actions>

        <x-menu-toolbar placeholder="Cari kanal atau penyedia" :search="$search" :reset-url="route('admin.channels.index')">
            <x-slot:filters>
                <label class="menu-filter">
                    <span>Status kanal</span>
                    <select name="active">
                        <option value="">Semua status</option>
                        <option value="1" @selected($active === '1')>Aktif</option>
                        <option value="0" @selected($active === '0')>Nonaktif</option>
                    </select>
                </label>
            </x-slot:filters>
        </x-menu-toolbar>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass table-wrap" style="padding: 8px 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Penyedia / rekening</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($channels as $channel)
                        <tr>
                            <td>{{ $channel->label }}</td>
                            <td class="note">{{ $channel->type->label() }}</td>
                            <td class="note">
                                {{ $channel->provider ?: '—' }}
                                @if ($channel->account_number)
                                    · {{ $channel->account_name }} · <span class="mono">{{ $channel->account_number }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($channel->is_active)
                                    <span class="chip chip-paid">Aktif</span>
                                @else
                                    <span class="chip">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('admin.channels.edit', $channel) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                    @if ($channel->is_active)
                                        <form method="POST" action="{{ route('admin.channels.deactivate', $channel) }}">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-secondary btn-sm">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note">Belum ada kanal pembayaran global.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-menu-pagination :paginator="$channels" />
        </x-menu-shell>
    </div>
</x-layout>
