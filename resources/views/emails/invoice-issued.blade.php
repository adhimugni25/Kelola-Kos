<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tagihan {{ $invoice->period }}</title>
</head>
<body style="background:#f4f6ee;margin:0;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#1c2114;">
    <div style="background:#ffffff;border:1px solid #dde3d0;border-radius:16px;margin:0 auto;max-width:560px;padding:28px;">
        <p style="color:#5a7f00;font-size:12px;font-weight:700;letter-spacing:0.08em;margin:0 0 8px;text-transform:uppercase;">
            Tagihan terbit
        </p>

        <h1 style="font-size:22px;margin:0 0 4px;">{{ $invoice->kost->name }}</h1>
        <p style="color:#5b6350;font-size:13px;margin:0 0 20px;">{{ $invoice->kost->address }}</p>

        <p style="font-size:14px;margin:0 0 4px;">Halo {{ $invoice->resident->full_name }},</p>
        <p style="font-size:14px;line-height:1.6;margin:0 0 18px;">
            Tagihan periode <strong>{{ $invoice->period }}</strong> sudah terbit.
            Jatuh tempo <strong>{{ $invoice->due_date->format('d/m/Y') }}</strong>.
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

        <p style="font-size:14px;line-height:1.6;margin:18px 0 0;">
            Unggah foto bukti pembayaran lewat aplikasi. Status akan berubah menjadi menunggu tinjauan setelah bukti dikirim.
        </p>

        <p style="margin:18px 0 0;">
            <a href="{{ route('resident.invoices.show', $invoice) }}"
                style="background:#bbff00;border-radius:10px;color:#1c2114;display:inline-block;font-size:14px;font-weight:700;padding:12px 18px;text-decoration:none;">
                Buka tagihan
            </a>
        </p>
    </div>
</body>
</html>
