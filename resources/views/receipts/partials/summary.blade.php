@php
    $invoice = $payment->invoice;
@endphp

<div style="font-family:Arial,Helvetica,sans-serif;color:#1c2114;">
    <p style="color:#5a7f00;font-size:12px;font-weight:700;letter-spacing:0.08em;margin:0 0 8px;text-transform:uppercase;">
        Bukti lunas
    </p>

    <h2 style="font-size:22px;margin:0 0 4px;">{{ $invoice->kost->name }}</h2>
    <p style="color:#5b6350;font-size:13px;margin:0 0 20px;">{{ $invoice->kost->address }}</p>

    <p style="font-size:14px;margin:0 0 4px;">Penghuni</p>
    <p style="font-size:15px;font-weight:600;margin:0 0 4px;">{{ $invoice->resident->full_name }}</p>
    <p style="font-size:14px;margin:0 0 18px;">
        Periode <strong>{{ $invoice->period }}</strong> · status <strong>Lunas</strong>
    </p>

    <table style="border-collapse:collapse;font-size:14px;width:100%;">
        <thead>
            <tr>
                <th style="border-bottom:1px solid #dde3d0;padding:8px 0;text-align:left;">Baris tagihan</th>
                <th style="border-bottom:1px solid #dde3d0;padding:8px 0;text-align:right;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;">{{ $item->description }}</td>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;text-align:right;font-family:monospace;">
                        Rp{{ number_format($item->amount, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td style="padding:10px 0;font-weight:700;">Total</td>
                <td style="padding:10px 0;text-align:right;font-family:monospace;font-weight:700;">
                    Rp{{ number_format($invoice->total(), 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    <p style="color:#5b6350;font-size:12px;line-height:1.7;margin:18px 0 0;">
        Metode: {{ $payment->method }}.<br>
        Diterima: {{ $payment->reviewed_at?->format('d/m/Y H:i') ?? '—' }}.<br>
        Ditinjau oleh: {{ $payment->reviewer?->name ?? '—' }}.<br>
        Kode bukti: <span style="font-family:monospace;">{{ $receipt->public_code }}</span>
    </p>

    <div style="border-top:1px solid #dde3d0;margin-top:20px;padding-top:18px;text-align:center;">
        <img src="{{ $qr }}" alt="QR bukti pembayaran {{ $invoice->period }}"
            width="220" height="220" style="display:inline-block;height:220px;width:220px;">
        <p style="color:#5b6350;font-size:12px;line-height:1.6;margin:10px 0 0;">
            Pindai QR ini untuk membuka bukti yang sama.
        </p>
        <p style="font-size:12px;margin:8px 0 0;">
            <a href="{{ $receipt->url() }}" style="color:#5a7f00;">Buka halaman bukti</a>
        </p>
    </div>
</div>
