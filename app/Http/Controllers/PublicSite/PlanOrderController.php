<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\PlanOrderStatus;
use App\Http\Controllers\Controller;
use App\Mail\PlanOrderReceivedMail;
use App\Models\PaymentChannel;
use App\Models\PlanOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PlanOrderController extends Controller
{
    public function create(int $plan): View
    {
        $plans = $this->plans();

        abort_unless($plans->has($plan), 404);

        return view('public.orders.create', [
            'plan' => $plans[$plan],
            'plans' => $plans->values(),
            'channels' => $this->platformChannels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plans = $this->plans();

        $data = $request->validate([
            'plan_months' => ['required', 'integer', Rule::in(array_keys($plans->all()))],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'kost_name' => ['required', 'string', 'max:120'],
            'kost_address' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_channel_id' => [
                'required',
                'integer',
                Rule::exists('payment_channels', 'id')->whereNull('kost_id')->where('is_active', true),
            ],
        ]);

        $plan = $plans[(int) $data['plan_months']];
        $channel = PaymentChannel::query()->whereKey($data['payment_channel_id'])->firstOrFail();

        $order = PlanOrder::create([
            'code' => Str::random(32),
            'plan_months' => (int) $plan['months'],
            'plan_label' => $plan['label'],
            'amount' => (int) $plan['price'],
            'full_name' => $data['full_name'],
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'],
            'kost_name' => $data['kost_name'],
            'kost_address' => $data['kost_address'],
            'note' => $data['note'] ?? null,
            'payment_channel_id' => $channel->id,
            'method' => $channel->label,
            'status' => PlanOrderStatus::PendingPayment,
        ]);

        try {
            Mail::to($order->email)->send(new PlanOrderReceivedMail($order));
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('public.orders.show', $order->code)
            ->with('status', 'Pesanan diterima. Simpan kode pesanan ini dan unggah bukti pembayaran.');
    }

    public function show(PlanOrder $order): View
    {
        $order->loadMissing('paymentChannel');

        return view('public.orders.show', [
            'order' => $order,
        ]);
    }

    public function storeProof(Request $request, PlanOrder $order): RedirectResponse
    {
        if (! in_array($order->status, [PlanOrderStatus::PendingPayment, PlanOrderStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'proof' => 'Bukti tidak bisa diunggah pada status pesanan ini.',
            ]);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $previous = $order->proof_path;
        $path = $request->file('proof')->store('plan-order-proofs/'.$order->id, 'local');

        $order->update([
            'proof_path' => $path,
            'status' => PlanOrderStatus::Submitted,
            'reject_reason' => null,
        ]);

        if ($previous && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }

        return redirect()
            ->route('public.orders.show', $order->code)
            ->with('status', 'Bukti pembayaran diterima. Pemilik sistem akan mengonfirmasi pesanan.');
    }

    /**
     * @return Collection<int, array{months: int, label: string, price: int, note: string}>
     */
    private function plans(): Collection
    {
        return collect(config('kelola.plans'))->keyBy('months');
    }

    private function platformChannels(): Collection
    {
        return PaymentChannel::query()
            ->active()
            ->forPlatform()
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }
}
