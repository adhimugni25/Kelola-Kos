<?php

namespace App\Mail;

use App\Models\Payment;
use App\Services\PaymentReceiptService;
use App\Services\QrCodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReceiptPaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment)
    {
    }

    public function envelope(): Envelope
    {
        $invoice = $this->payment->invoice;

        return new Envelope(
            subject: 'Bukti lunas '.$invoice->period.' — '.$invoice->kost->name,
        );
    }

    public function content(): Content
    {
        $payment = $this->payment->loadMissing([
            'invoice.items',
            'invoice.kost',
            'invoice.resident',
            'reviewer',
        ]);

        if (! $payment->relationLoaded('receipt')) {
            $payment->load('receipt');
        }

        $receipt = $payment->receipt ?? app(PaymentReceiptService::class)->issue($payment);
        $qr = app(QrCodeService::class)->dataUri($receipt->url());

        return new Content(
            view: 'emails.receipt-paid',
            with: [
                'receipt' => $receipt,
                'qr' => $qr,
            ],
        );
    }
}
