<x-layout :title="'Tinjau pesanan — ' . $kost->name">
    <div class="page" style="max-width: 820px;">
        <h1 class="page-title">Tinjau pesanan</h1>
        <p class="page-subtitle">{{ $kost->name }} · periksa sebelum disimpan</p>

        @include('resident.booking.steps', ['current' => 4])

        <div class="glass" style="padding: 20px; margin-bottom: 16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Identitas</h2>
            <p class="note" style="margin:0;">{{ $identity['full_name'] }} · {{ $identity['phone'] }} · {{ $identity['email'] }}</p>

            @foreach ($fields as $field)
                @php $value = $identity['fields'][$field->id] ?? null; @endphp
                @if ($value)
                    <p class="note" style="margin:6px 0 0;">
                        {{ $field->label }}:
                        {{ $field->type->value === 'file' ? 'berkas terlampir' : $value }}
                    </p>
                @endif
            @endforeach
        </div>

        <div class="glass" style="padding: 20px; margin-bottom: 16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Kamar</h2>
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <span class="mono" style="font-weight:600;">{{ $room->code }}</span>
                <span class="mono">Rp{{ number_format($room->price_monthly, 0, ',', '.') }} / bulan</span>
            </div>
            @if ($room->facilities->isNotEmpty())
                <p class="note" style="margin:6px 0 0;">Termasuk: {{ $room->facilities->pluck('name')->join(', ') }}</p>
            @endif
        </div>

        <div class="glass" style="padding: 20px; margin-bottom: 16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Layanan pribadi</h2>
            @forelse ($services as $service)
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:6px;">
                    <span>{{ $service->name }}</span>
                    <span class="mono">Rp{{ number_format($service->price_monthly, 0, ',', '.') }} / bulan</span>
                </div>
            @empty
                <p class="note" style="margin:0;">Tidak ada layanan pribadi.</p>
            @endforelse
        </div>

        <div class="glass" style="padding: 20px; margin-bottom: 16px;">
            <h2 style="font-size:18px;margin:0 0 10px;">Durasi</h2>
            <p class="note" style="margin:0;">
                {{ $durationMonths }} bulan · {{ $startDate->format('d/m/Y') }} – {{ $endDate->format('d/m/Y') }}
                · bayar {{ $payMode === 'upfront' ? 'sekaligus' : 'per bulan' }}
            </p>
            <p style="margin:12px 0 0;font-size:15px;">
                Perkiraan tagihan pertama:
                <span class="mono" style="font-weight:600;">Rp{{ number_format($estimate, 0, ',', '.') }}</span>
            </p>
            <p class="note" style="margin:6px 0 0;">Tagihan resmi dibuat setelah pesanan disimpan. Tidak ada pembayaran di layar ini.</p>
        </div>

        <form method="POST" action="{{ route('resident.book.confirm', $kost) }}">
            @csrf
            <button type="submit" class="btn btn-primary">Simpan pesanan</button>
            <a href="{{ route('resident.book.period', $kost) }}" class="btn btn-secondary">Kembali</a>
        </form>
    </div>
</x-layout>
