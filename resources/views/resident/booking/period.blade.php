<x-layout :title="'Durasi sewa — ' . $kost->name">
    <div class="page" style="max-width: 820px;">
        <h1 class="page-title">Durasi dan cara bayar</h1>
        <p class="page-subtitle">{{ $kost->name }}</p>

        @include('resident.booking.steps', ['current' => 3])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <div class="glass" style="padding: 24px;">
            <form method="POST" action="{{ route('resident.book.period.store', $kost) }}">
                @csrf

                <div class="field">
                    <label class="label" for="duration_months">Lama sewa (bulan)</label>
                    <select class="input" id="duration_months" name="duration_months">
                        @for ($month = 1; $month <= 12; $month++)
                            <option value="{{ $month }}" @selected((int) old('duration_months', $durationMonths) === $month)>
                                {{ $month }} bulan
                            </option>
                        @endfor
                    </select>
                    @error('duration_months') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label class="label">Cara bayar</label>

                    <label class="note" style="display:flex;gap:8px;align-items:flex-start;margin-bottom:10px;">
                        <input type="radio" name="pay_mode" value="monthly" @checked(old('pay_mode', $payMode) === 'monthly') style="margin-top:4px;">
                        <span>
                            <strong>Per bulan.</strong> Tagihan kamar dibuat tiap periode.
                        </span>
                    </label>

                    <label class="note" style="display:flex;gap:8px;align-items:flex-start;">
                        <input type="radio" name="pay_mode" value="upfront" @checked(old('pay_mode', $payMode) === 'upfront') style="margin-top:4px;">
                        <span>
                            <strong>Sekaligus.</strong> Satu tagihan kamar untuk seluruh durasi.
                        </span>
                    </label>

                    @error('pay_mode') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Lanjut tinjau pesanan</button>
                <a href="{{ route('resident.book.services', $kost) }}" class="btn btn-secondary">Kembali</a>
            </form>
        </div>
    </div>
</x-layout>
