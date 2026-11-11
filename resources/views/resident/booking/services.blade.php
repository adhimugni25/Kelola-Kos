<x-layout :title="'Pilih layanan — ' . $kost->name">
    <div class="page" style="max-width: 820px;">
        <h1 class="page-title">Layanan pribadi</h1>
        <p class="page-subtitle">{{ $kost->name }} · pilih bila perlu, boleh dilewati</p>

        @include('resident.booking.steps', ['current' => 2])

        @if ($errors->any())
            <p class="status" style="border-color: var(--danger); color: var(--danger);">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('resident.book.services.store', $kost) }}">
            @csrf

            @forelse ($services as $service)
                <label class="glass" style="display:block;padding:16px;margin-bottom:10px;cursor:pointer;">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:baseline;">
                        <span>
                            <input type="checkbox" name="services[]" value="{{ $service->id }}"
                                @checked(in_array($service->id, old('services', $selected), false))>
                            <span style="font-weight:600;margin-left:6px;">{{ $service->name }}</span>
                        </span>
                        <span class="mono" style="font-weight:600;">Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / orang / bulan</span>
                    </div>
                    @if ($service->note)
                        <p class="note" style="margin:8px 0 0;padding-left:22px;">{{ $service->note }}</p>
                    @endif
                </label>
            @empty
                <div class="glass" style="padding:20px;">
                    <p class="note" style="margin:0;">Kos ini tidak menawarkan layanan pribadi.</p>
                </div>
            @endforelse

            <button type="submit" class="btn btn-primary" style="margin-top:12px;">Lanjut atur durasi</button>
            <a href="{{ route('resident.book.room', $kost) }}" class="btn btn-secondary" style="margin-top:12px;">Kembali</a>
        </form>
    </div>
</x-layout>
