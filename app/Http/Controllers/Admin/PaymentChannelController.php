<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentChannelType;
use App\Http\Controllers\Controller;
use App\Models\PaymentChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentChannelController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $active = $request->query('active', '');

        return view('admin.channels.index', [
            'search' => $search,
            'active' => $active,
            'channels' => PaymentChannel::query()
                ->forPlatform()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('label', 'like', "%{$search}%")
                        ->orWhere('provider', 'like', "%{$search}%")
                        ->orWhere('account_name', 'like', "%{$search}%");
                }))
                ->when(in_array($active, ['0', '1'], true), fn ($query) => $query->where('is_active', (bool) $active))
                ->orderBy('sort_order')
                ->orderBy('label')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.channels.form', [
            'channel' => new PaymentChannel(['is_active' => true, 'sort_order' => 0]),
            'types' => PaymentChannelType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['kost_id'] = null;

        if ($request->hasFile('qr')) {
            $data['qr_path'] = $request->file('qr')->store('payment-qris/global', 'local');
        }

        unset($data['qr']);

        PaymentChannel::create($data);

        return redirect()
            ->route('admin.channels.index')
            ->with('status', 'Kanal pembayaran dibuat.');
    }

    public function edit(PaymentChannel $channel): View
    {
        abort_unless($channel->kost_id === null, 404);

        return view('admin.channels.form', [
            'channel' => $channel,
            'types' => PaymentChannelType::cases(),
        ]);
    }

    public function update(Request $request, PaymentChannel $channel): RedirectResponse
    {
        abort_unless($channel->kost_id === null, 404);

        $data = $this->validated($request);
        $data['kost_id'] = null;

        if ($request->hasFile('qr')) {
            if ($channel->qr_path) {
                Storage::disk('local')->delete($channel->qr_path);
            }

            $data['qr_path'] = $request->file('qr')->store('payment-qris/global', 'local');
        }

        unset($data['qr']);

        $channel->update($data);

        return redirect()
            ->route('admin.channels.index')
            ->with('status', 'Kanal pembayaran diperbarui.');
    }

    public function deactivate(PaymentChannel $channel): RedirectResponse
    {
        abort_unless($channel->kost_id === null, 404);

        $channel->update(['is_active' => false]);

        return redirect()
            ->route('admin.channels.index')
            ->with('status', 'Kanal pembayaran dinonaktifkan.');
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
