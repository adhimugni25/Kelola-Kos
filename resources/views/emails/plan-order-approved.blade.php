<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran disetujui</title>
</head>
<body style="background:#f4f6ee;margin:0;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#1c2114;">
    <div style="background:#ffffff;border:1px solid #dde3d0;border-radius:16px;margin:0 auto;max-width:560px;padding:28px;">
        <p style="color:#5a7f00;font-size:12px;font-weight:700;letter-spacing:0.08em;margin:0 0 8px;text-transform:uppercase;">
            Pembayaran disetujui
        </p>

        <h1 style="font-size:22px;margin:0 0 4px;">Aktivasi akun Kelola Kos</h1>
        <p style="color:#5b6350;font-size:13px;margin:0 0 20px;">Kode pesanan {{ $order->code }}</p>

        <p style="font-size:14px;margin:0 0 4px;">Halo {{ $order->full_name }},</p>
        <p style="font-size:14px;line-height:1.6;margin:0 0 18px;">
            Pembayaran paket <strong>{{ $order->plan_label }}</strong> untuk
            <strong>{{ $order->kost_name }}</strong> sudah kami konfirmasi.
            Buka tautan berikut untuk membuat sandi akun pengelola Anda.
        </p>

        <table style="border-collapse:collapse;font-size:14px;width:100%;">
            <tbody>
                <tr>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;color:#5b6350;">Paket</td>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;text-align:right;">{{ $order->plan_label }}</td>
                </tr>
                <tr>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;color:#5b6350;">Nominal</td>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;text-align:right;font-family:monospace;">Rp{{ number_format($order->amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;color:#5b6350;">Kos</td>
                    <td style="border-bottom:1px solid #eef1e6;padding:8px 0;text-align:right;">{{ $order->kost_name }}</td>
                </tr>
            </tbody>
        </table>

        <p style="margin:22px 0 0;">
            <a href="{{ url('/aktivasi/'.$token) }}"
                style="background:#bbff00;border-radius:999px;color:#1c2114;display:inline-block;font-size:14px;font-weight:700;padding:12px 22px;text-decoration:none;">
                Buat sandi akun
            </a>
        </p>

        <p style="color:#5b6350;font-size:12px;line-height:1.6;margin:18px 0 0;">
            Tautan berlaku sampai {{ $expiresAt->format('d/m/Y H:i') }}. Sandi hanya dibuat oleh Anda
            melalui tautan ini; kami tidak pernah mengirimkan sandi lewat email.
        </p>

        <p style="color:#5b6350;font-size:12px;line-height:1.6;margin:18px 0 0;">
            Jika tombol tidak berfungsi, buka tautan ini:<br>
            <span style="font-family:monospace;word-break:break-all;">{{ url('/aktivasi/'.$token) }}</span>
        </p>
    </div>
</body>
</html>
