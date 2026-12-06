<x-layout :title="$kost->name . ' — Kelola Kos'">
    <div class="page kost-detail-page">
        <p class="kost-back-link">
            <a href="{{ route('home') }}" class="note">&larr; Semua kos</a>
        </p>

        <section class="kost-detail-hero" aria-labelledby="kost-title">
            <div class="kost-hero-content">
                <div class="kost-eyebrow">
                    <span class="chip">{{ $kost->gender_policy->label() }}</span>
                </div>
                <h1 class="page-title" id="kost-title">{{ $kost->name }}</h1>
                <p class="kost-address">{{ $kost->address }}</p>
                @if ($kost->description)
                    <p class="kost-description" data-kost-description>{{ $kost->description }}</p>
                    @if (mb_strlen($kost->description) > 170)
                        <button class="kost-description-toggle" type="button" aria-expanded="false" data-description-toggle>
                            Lihat selengkapnya
                        </button>
                    @endif
                @endif
                <div class="kost-quick-facts">
                    <span><strong>{{ $availableRoomCount }}</strong> kamar tersedia</span>
                    @if ($lowestPrice !== null)
                        <span>Mulai <strong>Rp{{ number_format($lowestPrice, 0, ',', '.') }}</strong>/bulan</span>
                    @endif
                    @if ($kost->sharedFacilities->isNotEmpty())
                        <span><strong>{{ $kost->sharedFacilities->count() }}</strong> fasilitas umum</span>
                    @endif
                </div>
                @if ($kost->sharedFacilities->isNotEmpty() || $kost->personalServices->isNotEmpty())
                    <nav class="kost-section-nav" aria-label="Bagian detail kos">
                        <a href="#rooms">Kamar <span>{{ $availableRoomCount }}</span></a>
                        @if ($kost->sharedFacilities->isNotEmpty())
                            <a href="#facilities">Fasilitas <span>{{ $kost->sharedFacilities->count() }}</span></a>
                        @endif
                        @if ($kost->personalServices->isNotEmpty())
                            <a href="#services">Layanan <span>{{ $kost->personalServices->count() }}</span></a>
                        @endif
                    </nav>
                @endif
            </div>

            <aside class="glass kost-booking-panel" aria-label="Tindakan pemesanan">
                <span class="kost-panel-kicker">Mulai di sini</span>
                <h2>Pilih kamar yang cocok.</h2>
                @if ($lowestPrice !== null)
                    <p class="kost-panel-price">
                        Mulai <strong>Rp{{ number_format($lowestPrice, 0, ',', '.') }}</strong><span>/ bulan</span>
                    </p>
                @endif
                @guest
                    <a href="{{ route('public.kosts.show', $kost) }}#rooms" class="btn btn-primary btn-block">Lihat kamar tersedia</a>
                    <p class="kost-booking-note">Pilih kamar untuk mulai. Kamu akan diminta masuk atau daftar.</p>
                @else
                    @if (auth()->user()->isResident())
                        <a href="{{ route('public.kosts.show', $kost) }}#rooms" class="btn btn-primary btn-block">Lihat kamar tersedia</a>
                    @else
                        <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-secondary btn-block">Buka dasbor</a>
                    @endif
                @endguest
                <p class="kost-booking-note">Ketersediaan dan biaya ditampilkan sebelum konfirmasi.</p>
            </aside>
        </section>

        <section class="kost-detail-section" id="rooms" aria-labelledby="rooms-title">
            <div class="kost-section-heading">
                <div>
                    <span class="section-kicker">Pilihan kamar</span>
                    <h2 id="rooms-title">Kamar tersedia</h2>
                    <p class="note">Harga per bulan. Fasilitas tiap kamar bisa berbeda.</p>
                </div>
            </div>

            <form class="glass kost-filter-bar" method="GET" action="{{ route('public.kosts.show', $kost) }}#rooms" role="search">
                <div class="field kost-filter-field">
                    <label class="label" for="room-search">Cari kamar</label>
                    <input class="input" id="room-search" type="search" name="q" value="{{ $filters['q'] }}"
                        placeholder="Kode atau nama kamar" maxlength="80" autocomplete="off">
                </div>
                <div class="field kost-filter-field">
                    <label class="label" for="room-sort">Urutkan</label>
                    <select class="input" id="room-sort" name="sort">
                        <option value="code" @selected($filters['sort'] === 'code')>Kode kamar</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Harga termurah</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Harga termahal</option>
                    </select>
                </div>
                <div class="field kost-filter-field">
                    <label class="label" for="room-facility">Fasilitas</label>
                    <select class="input" id="room-facility" name="facility">
                        <option value="">Semua fasilitas</option>
                        @foreach ($roomFacilityNames as $facilityName)
                            <option value="{{ $facilityName }}" @selected($filters['facility'] === $facilityName)>{{ $facilityName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="kost-filter-actions">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a class="kost-filter-reset" href="{{ route('public.kosts.show', $kost) }}#rooms">Atur ulang</a>
                </div>
            </form>

            @if ($availableRoomCount === 0)
                <div class="glass kost-empty-state">
                    <strong>Belum ada kamar yang kosong.</strong>
                    <p class="note">Silakan kembali lagi nanti untuk melihat ketersediaan terbaru.</p>
                </div>
            @elseif ($rooms->isEmpty())
                <div class="glass kost-empty-state">
                    <strong>Tidak ada kamar yang cocok</strong>
                    <p class="note">Coba kata kunci atau fasilitas lain.</p>
                    <a class="kost-filter-reset" href="{{ route('public.kosts.show', $kost) }}#rooms">Hapus filter</a>
                </div>
            @else
                <p class="kost-result-meta">
                    Menampilkan {{ $rooms->firstItem() }}–{{ $rooms->lastItem() }} dari {{ $rooms->total() }} kamar
                </p>
                <div class="kost-room-grid">
                    @foreach ($rooms as $room)
                        @php($hasPhoto = $room->image_path && Storage::disk('local')->exists($room->image_path))
                        <article class="glass kost-room-card">
                            <div class="room-image-frame kost-room-image-frame {{ $hasPhoto ? '' : 'is-plate' }}">
                                @if ($hasPhoto)
                                    <img src="{{ route('rooms.image', $room) }}" alt="Gambar kamar {{ $room->code }}" class="room-image">
                                @else
                                    <div class="kost-room-plate" role="img" aria-label="Kamar {{ $room->code }} belum memiliki gambar">
                                        <span class="kost-room-plate-body">
                                            <span class="kost-room-plate-caption">Kamar</span>
                                            <span class="kost-room-plate-code">{{ $room->code }}</span>
                                        </span>
                                        <span class="kost-room-plate-icon" aria-hidden="true">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m2 2 20 20"/><path d="M10.41 10.41a2 2 0 1 1-2.83-2.83"/><path d="M13.5 13.5 6 21"/><path d="m18 12 3 3"/><path d="M3.59 3.59A2 2 0 0 0 3 5v14a2 2 0 0 0 2 2h14"/><path d="M21 15V5a2 2 0 0 0-2-2H9"/></svg>
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <div class="kost-room-card-body">
                                @if ($hasPhoto || $room->name)
                                    <div class="kost-room-card-heading">
                                        <div class="kost-room-identity">
                                            @if ($hasPhoto)
                                                <span class="kost-room-code">Kamar {{ $room->code }}</span>
                                            @endif
                                            @if ($room->name)
                                                <h3>{{ $room->name }}</h3>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                                @if ($room->facilities->isNotEmpty())
                                    <ul class="kost-room-facilities" aria-label="Fasilitas kamar">
                                        @foreach ($room->facilities->take(3) as $facility)
                                            <li>{{ $facility->name }}</li>
                                        @endforeach
                                        @if ($room->facilities->count() > 3)
                                            <li class="kost-room-more">+{{ $room->facilities->count() - 3 }} lainnya</li>
                                        @endif
                                    </ul>
                                @endif
                                @if ($room->description)
                                    <details class="kost-room-details">
                                        <summary>Detail kamar</summary>
                                        <p>{{ $room->description }}</p>
                                    </details>
                                @endif
                                <div class="kost-room-card-footer">
                                    <div class="kost-room-price"><strong>Rp{{ number_format($room->price_monthly, 0, ',', '.') }}</strong><small>/ bulan</small></div>
                                    @guest
                                        <a href="{{ route('resident.book.identity', ['kost' => $kost, 'room' => $room->id]) }}" class="kost-room-action">Pilih kamar</a>
                                    @else
                                        @if (auth()->user()->isResident())
                                            <a href="{{ route('resident.book.identity', ['kost' => $kost, 'room' => $room->id]) }}" class="kost-room-action">Pilih kamar</a>
                                        @else
                                            <span class="kost-room-action is-disabled">Khusus penghuni</span>
                                        @endif
                                    @endguest
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($rooms->hasPages())
                    <div class="kost-pagination">
                        <x-menu-pagination :paginator="$rooms" />
                    </div>
                @endif
            @endif
        </section>

        @if ($kost->sharedFacilities->isNotEmpty())
            <section class="kost-detail-section" id="facilities" aria-labelledby="facilities-title">
                <div class="kost-section-heading">
                    <div>
                        <span class="section-kicker">Area bersama</span>
                        <h2 id="facilities-title">Fasilitas umum</h2>
                        <p class="note">Sudah termasuk dalam area kos.</p>
                    </div>
                </div>

                <div class="kost-facilities-grid">
                    @foreach ($kost->sharedFacilities as $facility)
                        <article class="glass kost-facility-card">
                            <span class="kost-facility-mark" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                            </span>
                            <strong>{{ $facility->name }}</strong>
                            @if ($facility->note)
                                <span class="note">{{ $facility->note }}</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($kost->personalServices->isNotEmpty())
            <section class="kost-detail-section kost-services-section" id="services" aria-labelledby="services-title">
                <div class="kost-section-heading">
                    <div>
                        <span class="section-kicker">Layanan tambahan</span>
                        <h2 id="services-title">Layanan pribadi</h2>
                        <p class="note">Langganan per penghuni, ditagih terpisah dari harga kamar.</p>
                    </div>
                </div>

                <div class="glass table-wrap kost-services-table">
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
            </section>
        @endif
    </div>
</x-layout>
