<?php

namespace App\Services;

use App\Mail\InvoiceIssuedMail;
use App\Models\Invoice;
use Illuminate\Support\Facades\Mail;

class InvoiceMailer
{
    public function send(Invoice $invoice): void
    {
        $invoice->loadMissing(['kost', 'resident', 'items']);

        Mail::to($invoice->resident->email)->send(new InvoiceIssuedMail($invoice));
    }
}
