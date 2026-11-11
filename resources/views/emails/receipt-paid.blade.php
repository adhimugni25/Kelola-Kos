<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti lunas {{ $payment->invoice->period }}</title>
</head>
<body style="background:#f4f6ee;margin:0;padding:24px;">
    <div style="background:#ffffff;border:1px solid #dde3d0;border-radius:16px;margin:0 auto;max-width:560px;padding:28px;">
        @include('receipts.partials.summary')
    </div>
</body>
</html>
