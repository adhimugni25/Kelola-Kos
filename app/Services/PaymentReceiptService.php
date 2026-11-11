<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentReceipt;
use Illuminate\Support\Str;

class PaymentReceiptService
{
    public function issue(Payment $payment): PaymentReceipt
    {
        $receipt = $payment->receipt()->first();

        if ($receipt) {
            return $receipt;
        }

        $code = Str::random(32);

        return $payment->receipt()->firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'public_code' => $code,
                'signature' => $this->sign($code, $payment->id),
            ],
        );
    }

    public function verify(PaymentReceipt $receipt, ?string $signature): bool
    {
        if ($signature === null || $signature === '') {
            return false;
        }

        $expected = $this->sign($receipt->public_code, $receipt->payment_id);

        return hash_equals($expected, $signature);
    }

    public function resolve(string $publicCode, ?string $signature): ?PaymentReceipt
    {
        $receipt = PaymentReceipt::query()
            ->where('public_code', $publicCode)
            ->first();

        if (! $receipt || ! $this->verify($receipt, $signature)) {
            return null;
        }

        return $receipt;
    }

    private function sign(string $publicCode, int $paymentId): string
    {
        return hash_hmac(
            'sha256',
            $publicCode.'|'.$paymentId,
            (string) config('kelola.receipt_hmac_key'),
        );
    }
}
