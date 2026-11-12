<?php

namespace App\Http\Controllers\Resident;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->resident->user_id === auth()->id(), 404);

        if ($invoice->status === InvoiceStatus::Paid) {
            throw ValidationException::withMessages([
                'invoice' => 'Tagihan ini sudah lunas.',
            ]);
        }

        if ($invoice->status === InvoiceStatus::PendingReview) {
            throw ValidationException::withMessages([
                'invoice' => 'Bukti sebelumnya masih menunggu tinjauan pengelola.',
            ]);
        }

        $data = $request->validate([
            'payment_channel_id' => ['nullable', 'string', 'required_without:method'],
            'method' => ['nullable', 'string', 'max:60', 'required_without:payment_channel_id'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $channel = null;
        $selection = $data['payment_channel_id'] ?? null;

        if ($selection === 'cash') {
            $method = 'Tunai ke pengelola';
        } elseif ($selection !== null) {
            $channel = PaymentChannel::query()
                ->whereKey($selection)
                ->where('kost_id', $invoice->kost_id)
                ->where('is_active', true)
                ->first();

            if ($channel === null) {
                throw ValidationException::withMessages([
                    'payment_channel_id' => 'Kanal pembayaran tidak tersedia untuk kos ini.',
                ]);
            }

            $method = $channel->label;
        } else {
            $method = $data['method'];
        }

        $path = $request->file('proof')->store('payment-proofs/'.$invoice->kost_id, 'local');

        DB::transaction(function () use ($invoice, $channel, $method, $path): void {
            $invoice->payments()->create([
                'kost_id' => $invoice->kost_id,
                'resident_id' => $invoice->resident_id,
                'payment_channel_id' => $channel?->id,
                'method' => $method,
                'proof_path' => $path,
                'status' => PaymentStatus::Submitted,
            ]);

            $invoice->update(['status' => InvoiceStatus::PendingReview]);
        });

        return redirect()
            ->route('resident.invoices.show', $invoice)
            ->with('status', 'Bukti terkirim. Tagihan menunggu tinjauan pengelola.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        $payment->load('invoice.resident');

        abort_unless($payment->invoice->resident->user_id === auth()->id(), 404);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path, basename($payment->proof_path));
    }
}
