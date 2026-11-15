<x-layout title="Akun Pengelola — Kelola Kos">
    <div class="page">
        <x-menu-shell title="Akun pengelola" subtitle="Hanya akun pengelola yang dibuat di sini. Data kamar, penghuni, dan tagihan tidak ditampilkan.">
            <x-slot:actions>
                <a href="{{ route('admin.managers.create') }}" class="btn btn-primary">Buat akun pengelola</a>
            </x-slot:actions>

        <x-menu-toolbar placeholder="Cari nama, email, atau kos pengelola" :search="$search" :reset-url="route('admin.managers.index')" />

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        <div class="glass table-wrap" style="padding: 8px 0;">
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
                                <a href="{{ route('admin.managers.edit', $manager) }}" class="btn btn-secondary btn-sm">Ubah</a>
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
        <x-menu-pagination :paginator="$managers" />
        </x-menu-shell>
    </div>
</x-layout>
