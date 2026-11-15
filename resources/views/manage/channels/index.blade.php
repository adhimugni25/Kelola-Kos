<x-layout :title="'Metode bayar ' . $kost->name">
    <div class="page">
        <x-menu-shell
            title="Metode bayar {{ $kost->name }}"
            subtitle="Pilih penyedia pembayaran resmi yang dipakai kos ini, lalu isi rekening tujuan. Penghuni melihat metode yang aktif saat membayar."
        >
            <x-slot:actions>
                <a href="{{ route('manage.kosts.show', $kost) }}" class="btn btn-secondary">Kembali ke kos</a>
            </x-slot:actions>

            @if (session('status'))
                <p class="status" role="status">{{ session('status') }}</p>
            @endif

            @if ($errors->any())
                <p class="status" role="alert" style="border-color: var(--danger); color: var(--danger);">
                    {{ $errors->first() }}
                </p>
            @endif

            <form method="POST" action="{{ route('manage.kosts.channels.catalog', $kost) }}" enctype="multipart/form-data" class="pay-settings-form">
                @csrf
                @method('PUT')

                @php
                    $sectionCopy = [
                        'bank_transfer' => ['Transfer Bank', 'Rekening bank tujuan transfer manual.'],
                        'virtual_account' => ['Virtual Account', 'Nomor virtual account yang diberikan bank.'],
                        'ewallet' => ['E-Wallet', 'Nomor dompet digital tujuan pembayaran.'],
                        'qris' => ['QRIS', 'Satu kode QR untuk semua aplikasi pembayaran.'],
                    ];
                @endphp

                @foreach ($catalog as $type => $entries)
                    @php
                        $copy = $sectionCopy[$type] ?? [\Illuminate\Support\Str::headline($type), ''];
                        $activeCount = collect($entries)->filter(
                            fn (array $entry): bool => filter_var(
                                old("channels.{$entry['code']}.is_active", $entry['channel']?->is_active ?? false),
                                FILTER_VALIDATE_BOOLEAN,
                            ),
                        )->count();
                    @endphp

                    <section class="glass pay-settings-section" aria-labelledby="pay-section-{{ $type }}">
                        <header class="pay-settings-head">
                            <div>
                                <h2 class="pay-settings-title" id="pay-section-{{ $type }}">{{ $copy[0] }}</h2>
                                @if ($copy[1])
                                    <p class="pay-settings-note">{{ $copy[1] }}</p>
                                @endif
                            </div>
                            <span class="pay-count">
                                {{ $activeCount }} dari {{ count($entries) }} aktif
                            </span>
                        </header>

                        <div class="pay-provider-grid {{ $type === 'qris' ? 'is-single' : '' }}">
                            @foreach ($entries as $entry)
                                @php
                                    $code = $entry['code'];
                                    $channel = $entry['channel'];
                                    $isActive = filter_var(
                                        old("channels.{$code}.is_active", $channel?->is_active ?? false),
                                        FILTER_VALIDATE_BOOLEAN,
                                    );
                                    $qrData = $channel?->qrDataUri();
                                @endphp

                                <article class="pay-provider-card {{ $isActive ? 'is-active' : '' }}" data-pay-provider>
                                    <div class="pay-provider-head">
                                        <span class="pay-logo">
                                            <img
                                                src="{{ asset($entry['logo']) }}"
                                                alt="Logo {{ $entry['label'] }}"
                                                width="96"
                                                height="40"
                                                loading="lazy"
                                            >
                                        </span>

                                        <div class="pay-provider-name">
                                            <strong>{{ $entry['label'] }}</strong>
                                            <span class="pay-provider-status" data-pay-status>
                                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </div>

                                        <label class="pay-switch">
                                            <input type="hidden" name="channels[{{ $code }}][is_active]" value="0">
                                            <input
                                                type="checkbox"
                                                name="channels[{{ $code }}][is_active]"
                                                value="1"
                                                @checked($isActive)
                                                data-pay-toggle
                                            >
                                            <span class="pay-switch-track" aria-hidden="true">
                                                <span class="pay-switch-thumb"></span>
                                            </span>
                                            <span class="sr-only">Aktifkan {{ $entry['label'] }}</span>
                                        </label>
                                    </div>

                                    @if ($type === 'qris')
                                        <div class="pay-qris">
                                            @if ($qrData)
                                                <img class="pay-qris-preview" src="{{ $qrData }}" alt="Gambar QRIS {{ $kost->name }}">
                                            @else
                                                <p class="pay-qris-empty">Belum ada gambar QRIS.</p>
                                            @endif

                                            <label class="pay-qris-upload" for="qr-{{ $code }}">
                                                <span class="pay-qris-upload-title">Unggah gambar QRIS</span>
                                                <span class="pay-qris-upload-note">JPG atau PNG, maksimal 2 MB. Gambar diganti bila mengunggah berkas baru.</span>
                                                <input
                                                    class="input"
                                                    id="qr-{{ $code }}"
                                                    name="channels[{{ $code }}][qr]"
                                                    type="file"
                                                    accept=".jpg,.jpeg,.png"
                                                >
                                            </label>
                                            @error("channels.{$code}.qr")
                                                <p class="error">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @else
                                        <div class="pay-provider-fields">
                                            <label class="pay-field">
                                                <span class="pay-field-label">Nomor rekening</span>
                                                <input
                                                    class="input @error("channels.{$code}.account_number") is-invalid @enderror"
                                                    type="text"
                                                    inputmode="numeric"
                                                    autocomplete="off"
                                                    name="channels[{{ $code }}][account_number]"
                                                    value="{{ old("channels.{$code}.account_number", $channel?->account_number) }}"
                                                    placeholder="Nomor rekening atau nomor e-wallet"
                                                >
                                                @error("channels.{$code}.account_number")
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </label>

                                            <label class="pay-field">
                                                <span class="pay-field-label">Nama pemilik</span>
                                                <input
                                                    class="input @error("channels.{$code}.account_name") is-invalid @enderror"
                                                    type="text"
                                                    autocomplete="off"
                                                    name="channels[{{ $code }}][account_name]"
                                                    value="{{ old("channels.{$code}.account_name", $channel?->account_name) }}"
                                                    placeholder="Nama sesuai buku tabungan"
                                                >
                                                @error("channels.{$code}.account_name")
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </label>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="pay-savebar">
                    <p class="pay-savebar-note">Perubahan berlaku untuk penghuni setelah disimpan.</p>
                    <button type="submit" class="btn btn-primary">Simpan metode pembayaran</button>
                </div>
            </form>

            <section class="glass pay-extra" aria-labelledby="pay-extra-title">
                <header class="pay-settings-head">
                    <div>
                        <h2 class="pay-settings-title" id="pay-extra-title">Kanal tambahan</h2>
                        <p class="pay-settings-note">Kanal lama di luar katalog resmi. Tetap tersedia untuk penghuni selama aktif.</p>
                    </div>
                    <a href="{{ route('manage.kosts.channels.create', $kost) }}" class="btn btn-secondary btn-sm">Tambah kanal</a>
                </header>

                @if ($extraChannels->isEmpty())
                    <p class="note" style="margin:0;">Tidak ada kanal tambahan. Semua metode memakai katalog resmi di atas.</p>
                @else
                    <div class="pay-extra-list">
                        @foreach ($extraChannels as $channel)
                            <div class="pay-extra-row">
                                <div class="pay-extra-main">
                                    <strong>{{ $channel->label }}</strong>
                                    <span class="note">{{ $channel->type->label() }}@if ($channel->provider) · {{ $channel->provider }}@endif</span>
                                    @if ($channel->account_number)
                                        <span class="note mono">{{ $channel->account_number }} · a.n. {{ $channel->account_name ?: '—' }}</span>
                                    @endif
                                </div>

                                <div class="pay-extra-actions">
                                    <span class="chip {{ $channel->is_active ? 'chip-paid' : '' }}">
                                        {{ $channel->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <a href="{{ route('manage.kosts.channels.edit', [$kost, $channel]) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                    @if ($channel->is_active)
                                        <form method="POST" action="{{ route('manage.kosts.channels.deactivate', [$kost, $channel]) }}">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-secondary btn-sm">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </x-menu-shell>
    </div>
</x-layout>
