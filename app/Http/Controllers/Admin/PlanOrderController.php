<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AccountActivation;
use App\Models\PlanOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
}
