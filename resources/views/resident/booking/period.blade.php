<x-layout :title="'Durasi sewa ' . $kost->name">
    <div class="page booking-page">
        @include('resident.booking.header', ['current' => 3, 'room' => $room])

        @if ($errors->any())
            <p class="status booking-alert" role="alert">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('resident.book.period.store', $kost) }}" class="booking-form" data-booking-period>
            @csrf

            <section class="glass booking-panel" aria-labelledby="period-title">
                <h2 class="booking-panel-title" id="period-title">Durasi dan cara bayar</h2>
                <p class="booking-panel-note">Atur lama sewa dan frekuensi pembayaran kamar.</p>

                <div class="booking-fields-grid booking-period-fields">
                    <div class="field booking-field">
                        <label class="label" for="duration_months">Lama sewa</label>
                        <select class="input" id="duration_months" name="duration_months" data-duration-months>
                            @for ($month = 1; $month <= 12; $month++)
                                <option value="{{ $month }}" @selected((int) old('duration_months', $durationMonths) === $month)>
                                    {{ $month }} bulan
                                </option>
                            @endfor
                        </select>
                        @error('duration_months') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="booking-date-estimate" aria-live="polite">
                        <span class="booking-date-label">Tanggal selesai estimasi</span>
                        <strong data-end-date>{{ now()->addMonthsNoOverflow((int) old('duration_months', $durationMonths))->subDay()->translatedFormat('d F Y') }}</strong>
                    </div>
                </div>

                <fieldset class="booking-pay-modes">
                    <legend class="label">Cara bayar kamar</legend>
                    <label class="booking-choice">
                        <input type="radio" name="pay_mode" value="monthly" @checked(old('pay_mode', $payMode) === 'monthly')>
                        <span>
                            <strong>Per bulan</strong>
                            <span class="note">Tagihan kamar dibuat tiap periode.</span>
                        </span>
                    </label>
                    <label class="booking-choice">
                        <input type="radio" name="pay_mode" value="upfront" @checked(old('pay_mode', $payMode) === 'upfront')>
                        <span>
                            <strong>Sekaligus</strong>
                            <span class="note">Satu tagihan kamar untuk seluruh durasi.</span>
                        </span>
                    </label>
                    @error('pay_mode') <p class="error">{{ $message }}</p> @enderror
                </fieldset>
            </section>

            <section class="glass booking-cost-panel" aria-labelledby="estimate-title">
                <h2 class="booking-cost-title" id="estimate-title">Estimasi rincian biaya</h2>
                <div class="booking-cost-row">
                    <span>Sewa kamar <span class="note">({{ $room->code }})</span></span>
                    <span class="mono">Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bln</span>
                </div>
                @foreach ($selectedServices as $service)
                    <div class="booking-cost-row">
                        <span>{{ $service->name }}</span>
                        <span class="mono">+Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / bln</span>
                    </div>
                @endforeach
                <div class="booking-cost-row booking-cost-total">
                    <span>Total per bulan</span>
                    <span class="mono">Rp{{ number_format($monthlyTotal, 0, ',', '.') }}</span>
                </div>
                <div class="booking-cost-row booking-cost-duration-total">
                    <span>Durasi sewa ({{ (int) old('duration_months', $durationMonths) }} bulan)</span>
                    <span class="mono" data-duration-total data-monthly-total="{{ $monthlyTotal }}">
                        Rp{{ number_format($monthlyTotal * (int) old('duration_months', $durationMonths), 0, ',', '.') }}
                    </span>
                </div>
            </section>

            <div class="booking-actions booking-actions-between">
                <a href="{{ route('resident.book.services', $kost) }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Lanjut tinjau pesanan</button>
            </div>
        </form>
    </div>
</x-layout>
