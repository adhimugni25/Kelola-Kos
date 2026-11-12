<?php

namespace App\Mail;

use App\Models\PlanOrder;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlanOrderApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PlanOrder $order,
        public string $token,
        public CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pembayaran disetujui — aktivasi akun Kelola Kos',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plan-order-approved',
            with: [
                'order' => $this->order,
                'token' => $this->token,
                'expiresAt' => $this->expiresAt,
            ],
        );
    }
}
