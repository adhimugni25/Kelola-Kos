<x-layout :title="'Fasilitas ' . $kost->name">
    <div class="page">
        <h1 class="page-title">Fasilitas</h1>
        <p class="page-subtitle">Tiga daftar terpisah: fasilitas kamar di halaman kamar, fasilitas umum tanpa harga, layanan pribadi berbayar per orang per bulan.</p>

        <x-menu-toolbar placeholder="Cari fasilitas atau layanan" :search="$search" :reset-url="route('manage.kosts.facilities.index', $kost)" />

        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <section style="margin-bottom: 32px;">
            <h2 style="font-size:20px;margin:0 0 6px;">Fasilitas umum</h2>
            <p class="note" style="margin:0 0 12px;">Informasi saja, gratis, dan tidak masuk tagihan.</p>

            <div class="glass" style="padding: 16px; margin-bottom: 16px;">
                <form method="POST" action="{{ route('manage.kosts.facilities.shared.store', $kost) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    @csrf
                    <div style="flex:1 1 200px;">
                        <label class="label" for="shared_name">Nama</label>
                        <input class="input" id="shared_name" name="name" value="{{ old('name') }}" placeholder="Musala" required>
                    </div>
                    <div style="flex:2 1 260px;">
                        <label class="label" for="shared_note">Catatan</label>
                        <input class="input" id="shared_note" name="note" value="{{ old('note') }}" placeholder="Gratis">
                    </div>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </form>
            </div>

            @forelse ($facilities as $facility)
                <div class="glass" style="padding: 14px 16px; margin-bottom: 10px;">
                    <form method="POST" action="{{ route('manage.kosts.facilities.shared.update', [$kost, $facility]) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                        @csrf
                        @method('PUT')
                        <div style="flex:1 1 200px;">
                            <label class="label" for="shared_name_{{ $facility->id }}">Nama</label>
                            <input class="input" id="shared_name_{{ $facility->id }}" name="name" value="{{ $facility->name }}" required>
                        </div>
                        <div style="flex:2 1 260px;">
                            <label class="label" for="shared_note_{{ $facility->id }}">Catatan</label>
                            <input class="input" id="shared_note_{{ $facility->id }}" name="note" value="{{ $facility->note }}">
                        </div>
                        <button type="submit" class="btn btn-secondary">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('manage.kosts.facilities.shared.destroy', [$kost, $facility]) }}" onsubmit="return confirm('Hapus fasilitas ini?')" style="margin-top:8px;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;color:var(--danger);padding:0;">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="note">Belum ada fasilitas umum.</p>
            @endforelse
            <x-menu-pagination :paginator="$facilities" />
        </section>

        <section>
            <h2 style="font-size:20px;margin:0 0 6px;">Layanan pribadi</h2>
            <p class="note" style="margin:0 0 12px;">Langganan per penghuni, misalnya WiFi. Harga per orang per bulan, ditagih terpisah dari kamar.</p>

            <div class="glass" style="padding: 16px; margin-bottom: 16px;">
                <form method="POST" action="{{ route('manage.kosts.services.store', $kost) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    @csrf
                    <div style="flex:1 1 180px;">
                        <label class="label" for="service_name">Nama</label>
                        <input class="input" id="service_name" name="name" value="{{ old('name') }}" placeholder="WiFi" required>
                    </div>
                    <div style="flex:1 1 160px;">
                        <label class="label" for="service_price">Harga / bulan (Rp)</label>
                        <input class="input mono" id="service_price" name="price_monthly" type="number" min="0" value="{{ old('price_monthly') }}" required>
                    </div>
                    <div style="flex:2 1 220px;">
                        <label class="label" for="service_note">Catatan</label>
                        <input class="input" id="service_note" name="note" value="{{ old('note') }}" placeholder="Akses lewat voucher">
                    </div>
                    <label class="note" style="display:flex;gap:8px;align-items:center;min-height:44px;">
                        <input type="checkbox" name="is_active" value="1" checked> Aktif
                    </label>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </form>
            </div>

            @forelse ($services as $service)
                <div class="glass" style="padding: 14px 16px; margin-bottom: 10px;">
                    <form method="POST" action="{{ route('manage.kosts.services.update', [$kost, $service]) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                        @csrf
                        @method('PUT')
                        <div style="flex:1 1 180px;">
                            <label class="label" for="service_name_{{ $service->id }}">Nama</label>
                            <input class="input" id="service_name_{{ $service->id }}" name="name" value="{{ $service->name }}" required>
                        </div>
                        <div style="flex:1 1 160px;">
                            <label class="label" for="service_price_{{ $service->id }}">Harga / bulan (Rp)</label>
                            <input class="input mono" id="service_price_{{ $service->id }}" name="price_monthly" type="number" min="0" value="{{ $service->price_monthly }}" required>
                        </div>
                        <div style="flex:2 1 220px;">
                            <label class="label" for="service_note_{{ $service->id }}">Catatan</label>
                            <input class="input" id="service_note_{{ $service->id }}" name="note" value="{{ $service->note }}">
                        </div>
                        <label class="note" style="display:flex;gap:8px;align-items:center;min-height:44px;">
                            <input type="checkbox" name="is_active" value="1" @checked($service->is_active)> Aktif
                        </label>
                        <button type="submit" class="btn btn-secondary">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('manage.kosts.services.destroy', [$kost, $service]) }}" onsubmit="return confirm('Hapus layanan ini?')" style="margin-top:8px;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="nav-link" style="background:none;border:0;cursor:pointer;color:var(--danger);padding:0;">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="note">Belum ada layanan pribadi.</p>
            @endforelse
            <x-menu-pagination :paginator="$services" />
        </section>
    </div>
</x-layout>
