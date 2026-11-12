<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\PaymentReceiptService;
use App\Services\QrCodeService;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::query()
            ->whereHas('resident', fn ($query) => $query->where('user_id', auth()->id()))
            ->with(['kost', 'items'])
            ->orderByDesc('period')
            ->get();

        return view('resident.invoices.index', ['invoices' => $invoices]);
    }

    public function show(Invoice $invoice): View
    {
        abort_unless($invoice->resident->user_id === auth()->id(), 404);

        $invoice->load([
            'kost',
            'items',
            'payments' => fn ($query) => $query->orderByDesc('id'),
        ]);

        return view('resident.invoices.show', [
            'invoice' => $invoice,
            'latestPayment' => $invoice->payments->first(),
            'approvedPayment' => $invoice->payments->firstWhere('status', 'approved'),
            'channels' => $invoice->kost->paymentChannels()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get(),
        ]);
    }

    public function receipt(
        Invoice $invoice,
        PaymentReceiptService $receipts,
        QrCodeService $qr,
    ): View {
        abort_unless($invoice->resident->user_id === auth()->id(), 404);

        $payment = $invoice->payments()
            ->where('status', 'approved')
            ->latest('reviewed_at')
            ->first();

        abort_unless($payment !== null, 404);

        $receipt = $receipts->issue($payment);

        $payment->load([
            'invoice.items',
            'invoice.kost',
            'invoice.resident',
            'reviewer',
        ]);

        return view('receipts.show', [
            'receipt' => $receipt,
            'payment' => $payment,
            'qr' => $qr->dataUri($receipt->url()),
            'backUrl' => route('resident.invoices.show', $invoice),
        ]);
    }
}
