@php
    $rows = $plan['rows'];
    $firstRow = $rows[0]['data'] ?? [];
    $columns = array_intersect_key($plan['labels'], $firstRow);
    $preview = array_slice($rows, 0, 10);
@endphp

<x-layout :title="'Pratinjau impor ' . $import->original_name">
    <div class="page">
        <p style="margin:0 0 12px;">
            <a href="{{ route('manage.kosts.imports.index', $kost) }}" class="note" style="text-decoration:none;">&larr; Semua impor</a>
        </p>

        <h1 class="page-title">Pratinjau impor</h1>
        <p class="page-subtitle">
            {{ $import->kind->label() }} · <span class="mono">{{ $import->original_name }}</span>
            · {{ $import->created_at->format('d/m/Y H:i') }}
        </p>

        @include('manage.partials.nav', ['kost' => $kost])

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 20px; margin-bottom: 20px;">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;">
                <div>
                    <p style="margin:0;font-weight:600;">
                        {{ count($rows) }} baris siap disimpan
                        @if ($plan['errors'] !== [])
                            · {{ count($plan['errors']) }} masalah
                        @endif
                    </p>
                    <p class="note" style="margin:4px 0 0;">
                        Pratinjau belum mengubah data. Periksa dulu sebelum menekan simpan.
                    </p>
                </div>
                <span class="chip {{ $import->status->value === 'processed' ? 'chip-paid' : '' }} {{ $import->status->value === 'failed' ? 'chip-danger' : '' }}">
                    {{ $import->status->label() }}
                </span>
            </div>
        </div>

        @if ($plan['errors'] !== [])
            <div class="glass" style="padding: 20px; margin-bottom: 20px; border-color: var(--danger);">
                <h2 style="font-size:16px;margin:0 0 8px;color:var(--danger);">Perlu diperbaiki</h2>
                <ul class="note" style="margin:0;padding-left:18px;line-height:1.7;">
                    @foreach ($plan['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <p class="note" style="margin:10px 0 0;">Tidak ada data yang disimpan. Perbaiki file lalu unggah ulang.</p>
            </div>
        @endif

        @if ($rows !== [])
            <div class="glass" style="padding: 8px 0; overflow-x:auto; margin-bottom: 20px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            @foreach ($columns as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview as $row)
                            <tr>
                                <td class="mono note">{{ $row['line'] }}</td>
                                @foreach (array_keys($columns) as $key)
                                    @php($value = $row['data'][$key] ?? '')
                                    <td>
                                        @if (is_array($value))
                                            {{ implode(', ', $value) }}
                                        @elseif (is_int($value) && in_array($key, ['price_monthly', 'amount'], true))
                                            <span class="mono">Rp{{ number_format($value, 0, ',', '.') }}</span>
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (count($rows) > count($preview))
                <p class="note" style="margin:-10px 0 20px;">
                    Menampilkan {{ count($preview) }} dari {{ count($rows) }} baris.
                </p>
            @endif
        @endif

        @if ($import->status === \App\Enums\ImportStatus::Processed)
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Sudah disimpan</h2>
                <p class="note" style="margin:0;">File ini sudah diterapkan ke data kos. Unggah file baru untuk perubahan berikutnya.</p>
            </div>
        @elseif ($plan['errors'] === [] && $rows !== [])
            <div class="glass" style="padding:20px;">
                <h2 style="font-size:18px;margin:0 0 8px;">Simpan sekarang</h2>
                <p class="note" style="margin:0 0 12px;">
                    Data akan disimpan untuk {{ $kost->name }} saja. Kode kamar dipertahankan.
                </p>

                <form method="POST" action="{{ route('manage.kosts.imports.confirm', [$kost, $import]) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Simpan {{ count($rows) }} baris</button>
                </form>
            </div>
        @endif
    </div>
</x-layout>
