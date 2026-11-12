<x-layout :title="'Kanal bayar ' . $kost->name">
    <div class="page">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Kanal bayar {{ $kost->name }}</h1>
                <p class="page-subtitle">Penghuni memilih salah satu kanal aktif saat mengunggah bukti pembayaran.</p>
            </div>
            <a href="{{ route('manage.kosts.channels.create', $kost) }}" class="btn btn-primary">Tambah kanal</a>
        </div>

        @include('manage.partials.nav', ['kost' => $kost])

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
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
                                    <a href="{{ route('manage.kosts.channels.edit', [$kost, $channel]) }}" class="btn btn-secondary">Ubah</a>
                                    @if ($channel->is_active)
                                        <form method="POST" action="{{ route('manage.kosts.channels.deactivate', [$kost, $channel]) }}">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-secondary">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note">Belum ada kanal pembayaran. Penghuni masih bisa memakai data rekening lama atau tunai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
