<x-layout :title="'Form Penghuni ' . $kost->name">
    <div class="page">
        <h1 class="page-title">Form penghuni</h1>
        <p class="page-subtitle">Kolom inti selalu ada: nama lengkap, telepon, email. Tambahan di sini hanya yang kamu butuhkan, misalnya NIK atau foto KTP.</p>

        <x-menu-toolbar placeholder="Cari kunci atau label kolom" :search="$search" :reset-url="route('manage.kosts.fields.index', $kost)" />

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 16px; margin-bottom: 20px;">
            <form method="POST" action="{{ route('manage.kosts.fields.store', $kost) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                @csrf
                <div style="flex:1 1 160px;">
                    <label class="label" for="key">Kunci</label>
                    <input class="input mono" id="key" name="key" value="{{ old('key') }}" placeholder="nik" required>
                </div>
                <div style="flex:1 1 200px;">
                    <label class="label" for="label">Label</label>
                    <input class="input" id="label" name="label" value="{{ old('label') }}" placeholder="NIK" required>
                </div>
                <div style="flex:1 1 140px;">
                    <label class="label" for="type">Tipe</label>
                    <select class="input" id="type" name="type">
                        <option value="text" @selected(old('type') === 'text')>Teks</option>
                        <option value="file" @selected(old('type') === 'file')>Berkas</option>
                    </select>
                </div>
                <label class="note" style="display:flex;gap:8px;align-items:center;min-height:44px;">
                    <input type="checkbox" name="is_required" value="1" @checked(old('is_required'))> Wajib
                </label>
                <button type="submit" class="btn btn-primary">Tambah kolom</button>
            </form>
        </div>
        <x-menu-pagination :paginator="$fields" />

        <div class="glass" style="padding: 8px 0; overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kunci</th>
                        <th>Label</th>
                        <th>Tipe</th>
                        <th>Wajib</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fields as $field)
                        <tr>
                            <td class="mono">{{ $field->key }}</td>
                            <td>
                                <form method="POST" action="{{ route('manage.kosts.fields.update', [$kost, $field]) }}" id="field-{{ $field->id }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                    @csrf
                                    @method('PUT')
                                    <input class="input mono" name="key" value="{{ $field->key }}" style="max-width:140px;" required>
                                    <input class="input" name="label" value="{{ $field->label }}" style="max-width:200px;" required>
                                    <select class="input" name="type" style="max-width:120px;">
                                        <option value="text" @selected($field->type->value === 'text')>Teks</option>
                                        <option value="file" @selected($field->type->value === 'file')>Berkas</option>
                                    </select>
                                    <label class="note" style="display:flex;gap:6px;align-items:center;">
                                        <input type="checkbox" name="is_required" value="1" @checked($field->is_required)> Wajib
                                    </label>
                                    <button type="submit" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;">Simpan</button>
                                </form>
                            </td>
                            <td>{{ $field->type->value === 'file' ? 'Berkas' : 'Teks' }}</td>
                            <td>{{ $field->is_required ? 'Ya' : 'Tidak' }}</td>
                            <td class="actions">
                                <form method="POST" action="{{ route('manage.kosts.fields.destroy', [$kost, $field]) }}" onsubmit="return confirm('Hapus kolom ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;color:var(--danger);">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="note" style="padding:20px;">Belum ada kolom tambahan. Penghuni hanya mengisi data inti.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
