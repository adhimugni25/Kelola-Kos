<?php

namespace App\Mail;

use App\Models\PlanOrder;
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
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pembayaran disetujui — langganan kos aktif',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plan-order-approved',
            with: [
                'order' => $this->order,
            ],
        );
    }
}
