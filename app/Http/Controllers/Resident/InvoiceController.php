<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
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
        ]);
    }
}
