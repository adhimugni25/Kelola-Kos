<?php

namespace App\Services;

use App\Mail\ReceiptPaidMail;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

class ReceiptMailer
{
    public function send(Payment $payment): void
    {
        $payment->loadMissing([
            'invoice.items',
            'invoice.kost',
            'invoice.resident',
        ]);

        Mail::to($payment->invoice->resident->email)
            ->send(new ReceiptPaidMail($payment));
    }
}
