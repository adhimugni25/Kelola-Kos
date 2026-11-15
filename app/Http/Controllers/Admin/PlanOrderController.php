<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanOrderStatus;
use App\Http\Controllers\Controller;
use App\Mail\PlanOrderApprovedMail;
use App\Mail\PlanOrderRejectedMail;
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
        $search = trim((string) $request->query('search', ''));

        return view('admin.orders.index', [
            'status' => $status,
            'search' => $search,
            'counts' => PlanOrder::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'orders' => PlanOrder::query()
                ->when($status, fn ($query) => $query->where('status', $status->value))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('kost_name', 'like', "%{$search}%");
                    });
                })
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
            Mail::to($result->email)->send(new PlanOrderApprovedMail($result));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('warning', 'Pesanan disetujui, tetapi email konfirmasi gagal dikirim.');
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Pesanan disetujui dan langganan diaktifkan. Email konfirmasi dikirim ke '.$result->email.'.');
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
}
