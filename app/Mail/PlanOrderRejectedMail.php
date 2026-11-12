<?php

namespace App\Mail;

use App\Models\PlanOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlanOrderRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PlanOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pembayaran pesanan ditolak — '.$this->order->plan_label,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plan-order-rejected',
            with: [
                'order' => $this->order,
            ],
        );
    }
}
