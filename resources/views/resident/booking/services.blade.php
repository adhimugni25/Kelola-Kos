<x-layout :title="'Layanan tambahan ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 1, 'room' => $room])

        @if ($errors->any())
            <p class="status booking-alert" role="alert">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('resident.book.services.store', $kost) }}" class="booking-form">
            @csrf

            <section class="glass booking-panel" aria-labelledby="services-title">
                <div class="booking-panel-heading">
                    <div>
                        <h2 class="booking-panel-title" id="services-title">Layanan tambahan opsional</h2>
                        <p class="booking-panel-note">Pilih layanan yang ingin ditambahkan. Biaya layanan dihitung per bulan.</p>
                    </div>
                </div>

                <div class="booking-service-list">
                    @forelse ($services as $service)
                        <label class="booking-service-row">
                            <input
                                type="checkbox"
                                name="services[]"
                                value="{{ $service->id }}"
                                @checked(in_array($service->id, old('services', $selected), false))
                                data-service-price="{{ $service->price_monthly }}"
                            >
                            <span class="booking-service-copy">
                                <strong>{{ $service->name }}</strong>
                                @if ($service->note)
                                    <span class="note">{{ $service->note }}</span>
                                @endif
                                <span class="booking-service-price">+Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / bulan</span>
                            </span>
                        </label>
                    @empty
                        <div class="booking-empty">
                            <strong>Belum ada layanan tambahan</strong>
                            <p class="note">Kamu bisa lanjut tanpa memilih layanan.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="glass booking-cost-panel" aria-labelledby="estimate-title">
                <h2 class="booking-cost-title" id="estimate-title">Estimasi rincian biaya</h2>
                <div class="booking-cost-row">
                    <span>Sewa kamar <span class="note">({{ $room->code }})</span></span>
                    <span class="mono">Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bln</span>
                </div>
                <div class="booking-cost-row booking-cost-service-total" data-service-total-row>
                    <span>Layanan tambahan</span>
                    <span class="mono" data-service-total>Rp{{ number_format($selectedServices->sum('price_monthly'), 0, ',', '.') }} / bln</span>
                </div>
                <div class="booking-cost-row booking-cost-total">
                    <span>Total per bulan</span>
                    <span class="mono" data-monthly-total data-room-price="{{ $room->price_monthly }}" data-service-initial="{{ $selectedServices->sum('price_monthly') }}">
                        Rp{{ number_format($monthlyTotal, 0, ',', '.') }}
                    </span>
                </div>
                <p class="booking-cost-footnote">Total akhir mengikuti layanan yang dipilih dan durasi sewa.</p>
            </section>

            <div class="booking-actions booking-actions-between">
                <a href="{{ route('resident.book.identity', ['kost' => $kost, 'room' => $room->id]) }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Lanjut atur durasi</button>
            </div>
        </form>
    </div>
</x-layout>
