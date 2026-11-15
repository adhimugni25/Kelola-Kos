<x-layout :title="'Impor data ' . $kost->name">
    <div class="page">
        <h1 class="page-title">Impor data</h1>
        <p class="page-subtitle">Unggah kamar, penghuni, atau tagihan lama dari CSV/XLSX. Pratinjau dulu sebelum disimpan.</p>

        <x-menu-toolbar placeholder="Cari nama file impor" :search="$search" :reset-url="route('manage.kosts.imports.index', $kost)">
            <x-slot:filters>
                <label class="menu-filter">
                    <span>Status impor</span>
                    <select name="status">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\ImportStatus::cases() as $importStatus)
                            <option value="{{ $importStatus->value }}" @selected($status === $importStatus->value)>{{ $importStatus->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </x-slot:filters>
        </x-menu-toolbar>

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 20px; margin-bottom: 20px;">
            <h2 style="font-size:18px;margin:0 0 12px;">Unggah file</h2>

            <form method="POST" action="{{ route('manage.kosts.imports.store', $kost) }}" enctype="multipart/form-data">
                @csrf

                <div class="field">
                    <label class="label" for="kind">Jenis data</label>
                    <select class="input @error('kind') is-invalid @enderror" id="kind" name="kind" required>
                        @foreach ($kinds as $kind)
                            <option value="{{ $kind->value }}" @selected(old('kind') === $kind->value)>{{ $kind->label() }}</option>
                        @endforeach
                    </select>
                    @error('kind') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label" for="file">File CSV atau XLSX</label>
                    <input class="input @error('file') is-invalid @enderror" id="file" name="file" type="file"
                        accept=".csv,.xlsx" required>
                    <p class="note" style="margin-top:6px;">Maksimal 5 MB. File lain ditolak.</p>
                    @error('file') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Unggah dan pratinjau</button>
            </form>

            <div style="border-top:1px solid var(--line);margin-top:18px;padding-top:14px;">
                <p class="note" style="margin:0 0 6px;">Header yang dibaca:</p>
                <ul class="note" style="margin:0;padding-left:18px;line-height:1.7;">
                    <li><strong>Kamar</strong>: <span class="mono">code, price_monthly</span>. Opsional: <span class="mono">name, status, description, facilities</span>.</li>
                    <li><strong>Penghuni</strong>: <span class="mono">full_name, phone, email</span>.</li>
                    <li><strong>Tagihan</strong>: <span class="mono">resident_email, period, amount</span>. Opsional: <span class="mono">due_date, status, description</span>.</li>
                </ul>
                <p class="note" style="margin:8px 0 0;">
                    Kode kamar ditulis apa adanya dan tidak pernah diubah. Baris dengan kode yang sama akan memperbarui kamar lama.
                </p>
            </div>
        </div>
        <x-menu-pagination :paginator="$imports" />

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Diunggah</th>
                        <th>Jenis</th>
                        <th>File</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($imports as $import)
                        <tr>
                            <td class="note">{{ $import->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $import->kind->label() }}</td>
                            <td>
                                <span class="mono">{{ $import->original_name }}</span>
                                <span class="note">· {{ $import->user?->name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="chip {{ $import->status->value === 'processed' ? 'chip-paid' : '' }} {{ $import->status->value === 'failed' ? 'chip-danger' : '' }}">
                                    {{ $import->status->label() }}
                                </span>
                            </td>
                            <td class="actions">
                                <a href="{{ route('manage.kosts.imports.show', [$kost, $import]) }}" class="nav-link">
                                    {{ $import->status->value === 'processed' ? 'Lihat' : 'Pratinjau' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note" style="padding:20px;">Belum ada file yang diunggah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
