@php
    $owner = config('kelola.owner');
@endphp

<x-layout title="Kos & langganan — Kelola Kos">
    <div class="page">
        <h1 class="page-title">Kos dan langganan</h1>
        <p class="page-subtitle">Masa aktif dihitung per kos. Langganan yang berakhir tidak mengunci akses pengelola.</p>

        @include('admin.partials.nav')

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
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
                                    class="nav-link">Hubungi</a>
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
    </div>
</x-layout>
