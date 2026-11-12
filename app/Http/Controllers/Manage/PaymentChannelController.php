<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PaymentChannelType;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\PaymentChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentChannelController extends Controller
{
    public function index(Kost $kost): View
    {
        return view('manage.channels.index', [
            'kost' => $kost,
            'channels' => $kost->paymentChannels()
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get(),
        ]);
    }

    public function create(Kost $kost): View
    {
        return view('manage.channels.form', [
            'kost' => $kost,
            'channel' => new PaymentChannel(['is_active' => true, 'sort_order' => 0]),
            'types' => PaymentChannelType::cases(),
        ]);
    }

    public function store(Request $request, Kost $kost): RedirectResponse
    {
        $data = $this->validated($request);
        $data['kost_id'] = $kost->id;

        if ($request->hasFile('qr')) {
            $data['qr_path'] = $request->file('qr')->store('payment-qris/'.$kost->id, 'local');
        }

        unset($data['qr']);

        PaymentChannel::create($data);

        return redirect()
            ->route('manage.kosts.channels.index', $kost)
            ->with('status', 'Kanal pembayaran dibuat.');
    }

    public function edit(Kost $kost, PaymentChannel $channel): View
    {
        $this->ensureBelongs($kost, $channel);

        return view('manage.channels.form', [
            'kost' => $kost,
            'channel' => $channel,
            'types' => PaymentChannelType::cases(),
        ]);
    }

    public function update(Request $request, Kost $kost, PaymentChannel $channel): RedirectResponse
    {
        $this->ensureBelongs($kost, $channel);

        $data = $this->validated($request);
        $data['kost_id'] = $kost->id;

        if ($request->hasFile('qr')) {
            if ($channel->qr_path) {
                Storage::disk('local')->delete($channel->qr_path);
            }

            $data['qr_path'] = $request->file('qr')->store('payment-qris/'.$kost->id, 'local');
        }

        unset($data['qr']);

        $channel->update($data);

        return redirect()
            ->route('manage.kosts.channels.index', $kost)
            ->with('status', 'Kanal pembayaran diperbarui.');
    }

    public function deactivate(Kost $kost, PaymentChannel $channel): RedirectResponse
    {
        $this->ensureBelongs($kost, $channel);

        $channel->update(['is_active' => false]);

        return redirect()
            ->route('manage.kosts.channels.index', $kost)
            ->with('status', 'Kanal pembayaran dinonaktifkan.');
    }

    private function ensureBelongs(Kost $kost, PaymentChannel $channel): void
    {
        abort_unless($channel->kost_id === $kost->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(PaymentChannelType::class)],
            'label' => ['required', 'string', 'max:120'],
            'provider' => ['nullable', 'string', 'max:120'],
            'account_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
