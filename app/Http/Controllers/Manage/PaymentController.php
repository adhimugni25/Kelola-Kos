<?php

namespace App\Http\Controllers\Manage;

use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Payment;
use App\Services\PaymentReceiptService;
use App\Services\ReceiptMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request, Kost $kost): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $payments = $kost->payments()
            ->with(['invoice.items', 'resident', 'paymentChannel'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->whereHas('resident', fn ($resident) => $resident->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('invoice', fn ($invoice) => $invoice->where('period', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        return view('manage.payments.index', [
            'kost' => $kost,
            'search' => $search,
            'status' => $status,
            'pending' => (clone $payments)->where('status', PaymentStatus::Submitted->value)->orderBy('created_at')->paginate(20, ['*'], 'pending_page')->withQueryString(),
            'reviewed' => (clone $payments)->where('status', '!=', PaymentStatus::Submitted->value)->orderByDesc('reviewed_at')->paginate(20, ['*'], 'reviewed_page')->withQueryString(),
        ]);
    }

    public function show(Kost $kost, Payment $payment): View
    {
        $this->ensureBelongs($kost, $payment);

        $payment->load(['invoice.items', 'invoice.resident', 'resident', 'reviewer', 'paymentChannel']);

        return view('manage.payments.show', [
            'kost' => $kost,
            'payment' => $payment,
        ]);
    }

    public function approve(
        Request $request,
        Kost $kost,
        Payment $payment,
        ReceiptMailer $mailer,
    ): RedirectResponse {
        $this->ensureBelongs($kost, $payment);

        DB::transaction(function () use ($request, $payment): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah ditinjau. Setujui hanya sekali.',
                ]);
            }

            if ($invoice->status === InvoiceStatus::Paid) {
                throw ValidationException::withMessages([
                    'payment' => 'Tagihan ini sudah lunas.',
                ]);
            }

            $locked->update([
                'status' => PaymentStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'reject_reason' => null,
            ]);

            $invoice->update(['status' => InvoiceStatus::Paid]);

            $this->activateLeaseIfPending($invoice);

            app(PaymentReceiptService::class)->issue($locked);
        });

        $payment->refresh()->load(['invoice.items', 'invoice.kost', 'invoice.resident']);

        try {
            $mailer->send($payment);

            return redirect()
                ->route('manage.kosts.payments.show', [$kost, $payment])
                ->with('status', 'Pembayaran disetujui, tagihan lunas, email bukti terkirim.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('manage.kosts.payments.show', [$kost, $payment])
                ->with('warning', 'Status sudah lunas, tetapi email bukti gagal dikirim. Coba kirim ulang.');
        }
    }

    public function reject(Request $request, Kost $kost, Payment $payment): RedirectResponse
    {
        $this->ensureBelongs($kost, $payment);

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $payment, $data): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah ditinjau.',
                ]);
            }

            $locked->update([
                'status' => PaymentStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'reject_reason' => $data['reject_reason'],
            ]);

            $invoice->update(['status' => InvoiceStatus::Rejected]);
        });

        return redirect()
            ->route('manage.kosts.payments.show', [$kost, $payment])
            ->with('status', 'Pembayaran ditolak. Penghuni bisa mengunggah bukti baru.');
    }

    public function resend(Kost $kost, Payment $payment, ReceiptMailer $mailer): RedirectResponse
    {
        $this->ensureBelongs($kost, $payment);

        if ($payment->status !== PaymentStatus::Approved) {
            throw ValidationException::withMessages([
                'payment' => 'Email bukti hanya dikirim untuk pembayaran yang sudah disetujui.',
            ]);
        }

        try {
            $mailer->send($payment->load(['invoice.items', 'invoice.kost', 'invoice.resident']));

            return redirect()
                ->route('manage.kosts.payments.show', [$kost, $payment])
                ->with('status', 'Email bukti dikirim ulang.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('manage.kosts.payments.show', [$kost, $payment])
                ->with('warning', 'Email bukti masih gagal dikirim. Status lunas tidak berubah.');
        }
    }

    /**
     * Perbaiki status pada pembayaran yang sudah ada. Tidak membuat pembayaran baru.
     */
    public function markPaid(
        Request $request,
        Kost $kost,
        Payment $payment,
        ReceiptMailer $mailer,
    ): RedirectResponse {
        $this->ensureBelongs($kost, $payment);

        $changed = DB::transaction(function () use ($request, $payment): bool {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === InvoiceStatus::Paid) {
                return false;
            }

            $locked->update([
                'status' => PaymentStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'reject_reason' => null,
            ]);

            $invoice->update(['status' => InvoiceStatus::Paid]);

            $this->activateLeaseIfPending($invoice);

            app(PaymentReceiptService::class)->issue($locked);

            return true;
        });

        $redirect = redirect()->route('manage.kosts.payments.show', [$kost, $payment]);

        if (! $changed) {
            return $redirect->with('status', 'Tagihan ini sudah lunas.');
        }

        $payment->refresh()->load(['invoice.items', 'invoice.kost', 'invoice.resident', 'reviewer']);

        try {
            $mailer->send($payment);

            return $redirect->with('status', 'Status diperbaiki menjadi lunas, email bukti terkirim.');
        } catch (\Throwable $exception) {
            report($exception);

            return $redirect->with('warning', 'Status sudah lunas, tetapi email bukti gagal dikirim. Coba kirim ulang.');
        }
    }

    public function proof(Kost $kost, Payment $payment): StreamedResponse
    {
        $this->ensureBelongs($kost, $payment);

        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path, basename($payment->proof_path));
    }

    private function ensureBelongs(Kost $kost, Payment $payment): void
    {
        abort_unless($payment->kost_id === $kost->id, 404);
    }

    /**
     * Tagihan pertama yang lunas mengaktifkan sewa yang masih menunggu dan
     * menandai kamarnya terisi.
     */
    private function activateLeaseIfPending(Invoice $invoice): void
    {
        $lease = $invoice->lease()
            ->where('status', LeaseStatus::Pending->value)
            ->first();

        if ($lease !== null) {
            $lease->activate();
        }
    }
}
