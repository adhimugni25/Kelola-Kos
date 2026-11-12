<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanOrderStatus;
use App\Http\Controllers\Controller;
use App\Mail\PlanOrderApprovedMail;
use App\Mail\PlanOrderRejectedMail;
use App\Models\AccountActivation;
use App\Models\PlanOrder;
use App\Services\PlanOrderApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PlanOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = PlanOrderStatus::tryFrom((string) $request->query('status'));

        return view('admin.orders.index', [
            'status' => $status,
            'counts' => PlanOrder::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'orders' => PlanOrder::query()
                ->when($status, fn ($query) => $query->where('status', $status->value))
                ->with('paymentChannel')
                ->orderByDesc('created_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function show(PlanOrder $order): View
    {
        $order->load(['paymentChannel', 'reviewer', 'user', 'kost', 'subscription']);

        return view('admin.orders.show', [
            'order' => $order,
            'activation' => $order->user
                ? AccountActivation::query()
                    ->where('user_id', $order->user->id)
                    ->latest()
                    ->first()
                : null,
        ]);
    }

    public function proof(PlanOrder $order): StreamedResponse
    {
        abort_if($order->proof_path === null, 404);
        abort_unless(Storage::disk('local')->exists($order->proof_path), 404);

        return Storage::disk('local')->download($order->proof_path);
    }

    public function approve(Request $request, PlanOrder $order, PlanOrderApproval $approval): RedirectResponse
    {
        $result = $approval->approve($order, $request->user());

        if ($result === null) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('status', 'Pesanan ini sudah disetujui.');
        }

        try {
            Mail::to($result['order']->email)->send(
                new PlanOrderApprovedMail($result['order'], $result['token'], $result['expires_at'])
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('warning', 'Pesanan disetujui, tetapi email aktivasi gagal dikirim. Gunakan kirim ulang.');
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Pesanan disetujui. Email aktivasi dikirim ke '.$result['order']->email.'.');
    }

    public function reject(Request $request, PlanOrder $order, PlanOrderApproval $approval): RedirectResponse
    {
        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        $approval->reject($order, $request->user(), $data['reject_reason']);

        $order->refresh();

        try {
            Mail::to($order->email)->send(new PlanOrderRejectedMail($order));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('warning', 'Pesanan ditolak, tetapi email pemberitahuan gagal dikirim.');
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Pesanan ditolak. Email pemberitahuan dikirim ke '.$order->email.'.');
    }

    public function resend(Request $request, PlanOrder $order, PlanOrderApproval $approval): RedirectResponse
    {
        $result = $approval->resend($order);

        try {
            Mail::to($result['order']->email)->send(
                new PlanOrderApprovedMail($result['order'], $result['token'], $result['expires_at'])
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('warning', 'Tautan aktivasi dibuat, tetapi email gagal dikirim.');
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Email aktivasi dikirim ulang ke '.$result['order']->email.'.');
    }
}
