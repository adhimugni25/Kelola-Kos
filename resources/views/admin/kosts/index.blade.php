@php
    $owner = config('kelola.owner');
@endphp

<x-layout title="Kos & langganan — Kelola Kos">
    <div class="page">
        <x-menu-shell title="Kos dan langganan" subtitle="Masa aktif dihitung per kos. Langganan yang berakhir tidak mengunci akses pengelola.">
            <x-slot:actions>
                <a href="{{ route('admin.managers.index') }}" class="btn btn-secondary">Kelola akun pengelola</a>
            </x-slot:actions>

        <x-menu-toolbar placeholder="Cari nama kos, alamat, atau pengelola" :search="$search" :reset-url="route('admin.kosts.index')">
            <x-slot:filters>
                <label class="menu-filter">
                    <span>Status langganan</span>
                    <select name="subscription_status">
                        <option value="">Semua status</option>
                        <option value="active" @selected($subscriptionStatus === 'active')>Aktif</option>
                        <option value="expired" @selected($subscriptionStatus === 'expired')>Tidak aktif</option>
                    </select>
                </label>
            </x-slot:filters>
        </x-menu-toolbar>

        <div class="glass table-wrap" style="padding: 8px 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kos</th>
                        <th>Pengelola</th>
                        <th>Aktif sampai</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kosts as $kost)
                        @php
                            $subscription = $kost->currentSubscription();
                            $latest = $kost->latestSubscription();
                        @endphp

                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $kost->name }}</div>
                                <div class="note">{{ $kost->address }}</div>
                            </td>
                            <td class="note">
                                @forelse ($kost->managers as $manager)
                                    <div>{{ $manager->name }} · {{ $manager->email }}</div>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td class="mono">{{ $subscription?->ends_on->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @if ($subscription && $subscription->ends_on->lte(today()->addDays(30)))
                                    <span class="chip chip-danger">Segera berakhir</span>
                                @elseif ($subscription)
                                    <span class="chip chip-paid">Aktif</span>
                                @elseif ($latest)
                                    <span class="chip chip-danger">Berakhir</span>
                                @else
                                    <span class="chip">Belum ada langganan</span>
                                @endif
                            </td>
                            <td>
                                <a href="mailto:{{ $owner['email'] }}?subject={{ rawurlencode('Perpanjangan langganan '.$kost->name) }}"
                                    class="btn btn-secondary btn-sm">Hubungi</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note" style="padding:20px;">Belum ada kos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-menu-pagination :paginator="$kosts" />
        </x-menu-shell>
    </div>
</x-layout>
