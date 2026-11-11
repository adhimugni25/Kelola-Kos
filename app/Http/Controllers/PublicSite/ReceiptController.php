<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\PaymentReceipt;
use App\Services\PaymentReceiptService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function show(
        Request $request,
        PaymentReceipt $receipt,
        PaymentReceiptService $receipts,
        QrCodeService $qr,
    ): View {
        $signature = $request->query('sig');

        abort_unless(
            is_string($signature) && $receipts->verify($receipt, $signature),
            404,
        );

        $receipt->load([
            'payment.invoice.items',
            'payment.invoice.kost',
            'payment.invoice.resident',
            'payment.reviewer',
        ]);

        return view('receipts.show', [
            'receipt' => $receipt,
            'payment' => $receipt->payment,
            'qr' => $qr->dataUri($receipt->url()),
            'backUrl' => null,
        ]);
    }
}
