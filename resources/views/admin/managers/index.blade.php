<x-layout title="Akun Pengelola — Kelola Kos">
    <div class="page">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;">
            <div>
                <h1 class="page-title">Akun pengelola</h1>
                <p class="page-subtitle">Hanya akun pengelola yang dibuat di sini. Data kamar, penghuni, dan tagihan tidak ditampilkan.</p>
            </div>
            <a href="{{ route('admin.managers.create') }}" class="btn btn-primary">Buat akun pengelola</a>
        </div>

        @include('admin.partials.nav')

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Kos yang diurus</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($managers as $manager)
                        <tr>
                            <td>{{ $manager->name }}</td>
                            <td class="mono">{{ $manager->email }}</td>
                            <td class="note">
                                {{ $manager->kosts->pluck('name')->join(', ') ?: 'Belum dihubungkan' }}
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.managers.edit', $manager) }}" class="nav-link">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="note" style="padding:20px;">Belum ada akun pengelola.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
