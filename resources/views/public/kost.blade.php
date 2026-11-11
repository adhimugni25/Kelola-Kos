<x-layout :title="$kost->name . ' — Kelola Kos'">
    <div class="page">
        <p style="margin:0 0 16px;">
            <a href="{{ route('home') }}" class="note" style="text-decoration:none;">&larr; Semua kos</a>
        </p>

        <section style="display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap;align-items:flex-start;margin-bottom:28px;">
            <div style="max-width:640px;">
                <span class="chip">{{ $kost->gender_policy->label() }}</span>
                <h1 class="page-title" style="margin-top:12px;">{{ $kost->name }}</h1>
                <p class="page-subtitle" style="margin-bottom:12px;">{{ $kost->address }}</p>
                @if ($kost->description)
                    <p class="note" style="margin:0;">{{ $kost->description }}</p>
                @endif
            </div>

            <div class="glass" style="padding:18px;min-width:240px;">
                <p class="note" style="margin:0 0 10px;">Tertarik dengan kos ini?</p>
                @guest
                    <a href="{{ route('register') }}" class="btn btn-primary btn-block">Daftar sebagai penghuni</a>
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-block" style="margin-top:8px;">Masuk</a>
                @else
                    @if (auth()->user()->isResident())
                        <a href="{{ route('resident.book.identity', $kost) }}" class="btn btn-primary btn-block">Pesan kamar</a>
                    @else
                        <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-secondary btn-block">Buka dasbor</a>
                    @endif
                @endguest
                <p class="note" style="margin:10px 0 0;">Pemesanan kamar dilakukan setelah masuk. Tidak ada pembayaran di halaman ini.</p>
            </div>
        </section>

        <section style="margin-bottom:28px;">
            <h2 style="font-size:20px;margin:0 0 12px;">Kamar tersedia</h2>

            @forelse ($kost->rooms as $room)
                <div class="glass" style="padding:16px;margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:baseline;">
                        <div>
                            <span class="mono" style="font-size:17px;font-weight:600;">{{ $room->code }}</span>
                            @if ($room->name)
                                <span class="note">· {{ $room->name }}</span>
                            @endif
                        </div>
                        <div class="mono" style="font-weight:600;">Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bulan</div>
                    </div>

                    @if ($room->facilities->isNotEmpty())
                        <p class="note" style="margin:8px 0 0;">
                            Termasuk: {{ $room->facilities->pluck('name')->join(', ') }}
                        </p>
                    @endif

                    @if ($room->description)
                        <p class="note" style="margin:6px 0 0;">{{ $room->description }}</p>
                    @endif
                </div>
            @empty
                <div class="glass" style="padding:20px;">
                    <p class="note" style="margin:0;">Belum ada kamar yang kosong saat ini.</p>
                </div>
            @endforelse
        </section>

        <section style="margin-bottom:28px;">
            <h2 style="font-size:20px;margin:0 0 6px;">Fasilitas umum</h2>
            <p class="note" style="margin:0 0 12px;">Informasi saja, sudah tersedia di kos dan tidak menambah tagihan.</p>

            @if ($kost->sharedFacilities->isEmpty())
                <p class="note">Belum ada fasilitas umum yang dicatat.</p>
            @else
                <div class="grid-cards">
                    @foreach ($kost->sharedFacilities as $facility)
                        <div class="glass" style="padding:14px 16px;">
                            <div style="font-weight:600;">{{ $facility->name }}</div>
                            @if ($facility->note)
                                <div class="note" style="margin-top:4px;">{{ $facility->note }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <h2 style="font-size:20px;margin:0 0 6px;">Layanan pribadi</h2>
            <p class="note" style="margin:0 0 12px;">Langganan per penghuni, ditagih terpisah dari harga kamar.</p>

            @if ($kost->personalServices->isEmpty())
                <p class="note">Belum ada layanan pribadi.</p>
            @else
                <div class="glass" style="padding:8px 0;overflow-x:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th>Harga</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kost->personalServices as $service)
                                <tr>
                                    <td>{{ $service->name }}</td>
                                    <td class="mono">Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / orang / bulan</td>
                                    <td class="note">{{ $service->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layout>
