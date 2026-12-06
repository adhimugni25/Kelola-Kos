<x-layout :title="'Buat kamar massal ' . $kost->name">
    <div class="page">
        <x-menu-shell title="Buat kamar massal" subtitle="Atur rentang dan fasilitas per kelompok, lalu cocokkan foto berdasarkan kode kamar.">
            <x-slot:actions>
                <a href="{{ route('manage.kosts.rooms.index', $kost) }}" class="btn">Kembali ke daftar kamar</a>
            </x-slot:actions>

            @if ($errors->any())
                <div class="status" role="alert" style="border-color:var(--danger);color:var(--danger);">
                    <strong>Periksa data berikut:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('manage.kosts.rooms.bulk-store', $kost) }}" enctype="multipart/form-data" class="bulk-room-form">
                @csrf
                <div class="bulk-intro"><strong>Mulai dari dua kode.</strong> Isi kode kamar pertama dan terakhir dalam kelompok. Sistem membuat nomor di antaranya secara otomatis. Contoh: <code>1A</code> sampai <code>3A</code> menjadi 1A, 2A, 3A; <code>BA01</code> sampai <code>BA03</code> menjadi BA01, BA02, BA03. Foto bersifat opsional; jika diunggah, foto hanya dipasangkan bila nama file sama dengan kode kamar. Maksimal 300 kamar per proses.</div>
                <div id="room-groups" class="room-groups">
                    <fieldset class="room-group glass">
                        <legend>Kelompok kamar 1</legend>
                        <label>Kode kamar pertama<input name="groups[0][code_first]" value="{{ old('groups.0.code_first', 'A001') }}" maxlength="40" required></label>
                        <label>Kode kamar terakhir<input name="groups[0][code_last]" value="{{ old('groups.0.code_last', 'A010') }}" maxlength="40" required></label>
                        <label>Harga per bulan<input name="groups[0][price_monthly]" type="number" min="0" max="1000000000" value="{{ old('groups.0.price_monthly') }}" required></label>
                        <label>Status<select name="groups[0][status]" required><option value="available">Tersedia</option><option value="occupied">Terisi</option><option value="booked">Dipesan</option></select></label>
                        <label class="wide">Fasilitas, satu per baris<textarea name="groups[0][facilities]" rows="3" placeholder="AC&#10;Lemari"></textarea></label>
                    </fieldset>
                </div>
                <div id="room-code-preview" class="room-code-preview" aria-live="polite">Contoh kode yang akan dibuat: A001, A002, A003, …, A010</div>
                <button type="button" class="btn" id="add-room-group">Tambah kelompok</button>

                <label class="bulk-images">Foto kamar (opsional, pilih semua file sekaligus)
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                </label>
                <p id="image-preview" aria-live="polite">Belum ada foto dipilih.</p>
                <button type="submit" class="btn btn-primary">Validasi dan buat kamar</button>
            </form>
        </x-menu-shell>
    </div>

    <style>
        .bulk-room-form { display:grid; gap:22px; max-width:1080px; }
        .bulk-intro { padding:18px 20px; border:1px solid var(--line); border-radius:10px; background:var(--panel-solid); line-height:1.65; }
        .room-groups { display:grid; gap:16px; }
        .room-group { border:1px solid var(--line); border-radius:10px; padding:20px; display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
        .room-group legend { padding:0 8px; font-weight:700; }
        .room-group label,.bulk-images { display:grid; gap:7px; font-weight:600; }
        .room-group input,.room-group select,.room-group textarea,.bulk-images input { width:100%; min-height:44px; padding:10px 12px; border:1px solid var(--line); border-radius:7px; background:var(--panel-solid); color:var(--text); font:inherit; }
        .room-group input:focus-visible,.room-group select:focus-visible,.room-group textarea:focus-visible,.bulk-images input:focus-visible { outline:2px solid var(--accent-9); outline-offset:2px; }
        .room-group .wide { grid-column:span 2; }
        .room-code-preview { padding:12px 14px; border-radius:7px; background:var(--accent-3); color:var(--text); font-weight:600; overflow-wrap:anywhere; }
        .bulk-images { max-width:100%; padding:18px 20px; border:1px solid var(--line); border-radius:10px; background:var(--panel-solid); }
        .bulk-room-form button:disabled { cursor:not-allowed; opacity:.7; }
        #image-preview { margin:0; color:var(--text-muted); overflow-wrap:anywhere; }
        @media(max-width:760px) { .room-group { grid-template-columns:repeat(2,minmax(0,1fr)); } .room-group .wide { grid-column:1/-1; } }
        @media(max-width:480px) { .room-group { grid-template-columns:1fr; padding:16px; } .room-group .wide { grid-column:auto; } }
    </style>
    <script nonce="{{ $cspNonce ?? '' }}">
        (() => {
            const groups = document.getElementById('room-groups');
            const addButton = document.getElementById('add-room-group');
            const preview = document.getElementById('image-preview');
            const codePreview = document.getElementById('room-code-preview');
            const form = document.querySelector('.bulk-room-form');
            const submitButton = form.querySelector('[type="submit"]');
            let groupIndex = 1;

            addButton.addEventListener('click', () => {
                if (groupIndex >= 30) return;
                const template = groups.querySelector('.room-group').cloneNode(true);
                template.querySelector('legend').textContent = `Kelompok kamar ${groupIndex + 1}`;
                template.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/groups\[\d+\]/, `groups[${groupIndex}]`);
                    if (field.name.endsWith('[code_first]')) field.value = '';
                    else if (field.name.endsWith('[code_last]')) field.value = '';
                    else if (field.name.endsWith('[status]')) field.value = 'available';
                    else field.value = '';
                });
                const first = template.querySelector('[name$="[code_first]"]');
                const last = template.querySelector('[name$="[code_last]"]');
                const codeExample = document.createElement('p');
                codeExample.className = 'room-code-preview';
                codeExample.setAttribute('aria-live', 'polite');
                codeExample.textContent = 'Isi kode pertama dan terakhir untuk melihat contoh urutan.';
                template.append(codeExample);
                [first, last].forEach((field) => field.addEventListener('input', () => updateCodePreview(first, last, codeExample)));
                groups.append(template);
                groupIndex++;
            });

            function updateCodePreview(firstField, lastField, target) {
                const firstMatch = firstField.value.match(/^(.*?)(\d+)(.*?)$/);
                const lastMatch = lastField.value.match(/^(.*?)(\d+)(.*?)$/);
                if (!firstMatch || !lastMatch || firstMatch[1] !== lastMatch[1] || firstMatch[3] !== lastMatch[3]) {
                    target.textContent = 'Pastikan huruf pada kedua kode sama, dan bagian nomornya berurutan.';
                    return;
                }
                const start = Number(firstMatch[2]);
                const end = Number(lastMatch[2]);
                if (end < start || end - start > 299) {
                    target.textContent = 'Nomor akhir harus lebih besar. Maksimal 300 kamar per kelompok.';
                    return;
                }
                const width = Math.max(firstMatch[2].length, lastMatch[2].length);
                const samples = [start, Math.min(start + 1, end), Math.min(start + 2, end)]
                    .map((number) => `${firstMatch[1]}${String(number).padStart(width, '0')}${firstMatch[3]}`);
                const lastCode = `${lastMatch[1]}${String(end).padStart(width, '0')}${lastMatch[3]}`;
                target.textContent = `Contoh kode yang akan dibuat: ${[...new Set(samples), ...(end - start > 2 ? ['…'] : []), lastCode].join(', ')}`;
            }

            const initialFirst = groups.querySelector('[name="groups[0][code_first]"]');
            const initialLast = groups.querySelector('[name="groups[0][code_last]"]');
            [initialFirst, initialLast].forEach((field) => field.addEventListener('input', () => updateCodePreview(initialFirst, initialLast, codePreview)));

            document.querySelector('input[name="images[]"]').addEventListener('change', (event) => {
                const files = [...event.target.files];
                preview.textContent = files.length ? files.map((file) => file.name).join(', ') : 'Belum ada foto dipilih.';
            });

            form.addEventListener('submit', () => {
                submitButton.disabled = true;
                submitButton.textContent = 'Memvalidasi dan menyimpan…';
            });
        })();
    </script>
</x-layout>
