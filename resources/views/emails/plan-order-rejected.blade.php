<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan ditolak</title>
</head>
<body style="background:#f4f6ee;margin:0;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#1c2114;">
    <div style="background:#ffffff;border:1px solid #dde3d0;border-radius:16px;margin:0 auto;max-width:560px;padding:28px;">
        <p style="color:#b3261e;font-size:12px;font-weight:700;letter-spacing:0.08em;margin:0 0 8px;text-transform:uppercase;">
            Pesanan ditolak
        </p>

        <h1 style="font-size:22px;margin:0 0 4px;">Pembayaran belum sesuai</h1>
        <p style="color:#5b6350;font-size:13px;margin:0 0 20px;">Kode pesanan {{ $order->code }}</p>

        <p style="font-size:14px;margin:0 0 4px;">Halo {{ $order->full_name }},</p>
        <p style="font-size:14px;line-height:1.6;margin:0 0 18px;">
            Bukti pembayaran paket <strong>{{ $order->plan_label }}</strong> untuk
            <strong>{{ $order->kost_name }}</strong> belum dapat kami konfirmasi.
        </p>

        <div style="background:#fdf1f0;border:1px solid #f2c7c3;border-radius:12px;padding:14px;margin-bottom:18px;">
            <p style="color:#b3261e;font-size:12px;font-weight:700;margin:0 0 4px;">Alasan</p>
            <p style="font-size:14px;line-height:1.6;margin:0;">{{ $order->reject_reason }}</p>
        </div>

        <table style="border-collapse:collapse;font-size:14px;width:100%;">
            <tbody>
                <tr>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;color:#5b6350;">Nominal</td>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;text-align:right;font-family:monospace;">Rp{{ number_format($order->amount, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <p style="margin:22px 0 0;">
            <a href="{{ url('/pesanan/'.$order->code) }}"
                style="background:#bbff00;border-radius:999px;color:#1c2114;display:inline-block;font-size:14px;font-weight:700;padding:12px 22px;text-decoration:none;">
                Unggah bukti baru
            </a>
        </p>

        <p style="color:#5b6350;font-size:12px;line-height:1.6;margin:18px 0 0;">
            Jika tombol tidak berfungsi, buka tautan ini:<br>
            <span style="font-family:monospace;word-break:break-all;">{{ url('/pesanan/'.$order->code) }}</span>
        </p>
    </div>
</body>
</html>
