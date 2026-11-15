<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PaymentChannelType;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\PaymentChannel;
use App\Services\PaymentCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentChannelController extends Controller
{
    public function index(Kost $kost): View
    {
        $channels = $kost->paymentChannels()
            ->get()
            ->keyBy(fn (PaymentChannel $channel): string => $channel->type->value.'|'.strtolower((string) $channel->provider));

        $catalog = [];

        foreach (PaymentCatalog::grouped() as $type => $entries) {
            $catalog[$type] = array_map(function (array $entry) use ($channels): array {
                $entry['channel'] = $channels->get($entry['type'].'|'.strtolower($entry['provider']));

                return $entry;
            }, $entries);
        }

        $extraChannels = $channels->filter(
            fn (PaymentChannel $channel): bool => PaymentCatalog::logoFor($channel->type, $channel->provider) === null,
        );

        return view('manage.channels.index', [
            'kost' => $kost,
            'catalog' => $catalog,
            'extraChannels' => $extraChannels,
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

    public function saveCatalog(Request $request, Kost $kost): RedirectResponse
    {
        $catalog = PaymentCatalog::flat();

        $rules = ['channels' => ['nullable', 'array']];

        foreach ($catalog as $code => $entry) {
            $rules["channels.{$code}"] = ['nullable', 'array'];
            $rules["channels.{$code}.is_active"] = ['nullable', 'boolean'];

            if ($entry['type'] === PaymentChannelType::Qris->value) {
                $rules["channels.{$code}.qr"] = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'];
            } else {
                $rules["channels.{$code}.account_number"] = ['nullable', 'string', 'max:60'];
                $rules["channels.{$code}.account_name"] = ['nullable', 'string', 'max:120'];
            }
        }

        $request->validate($rules);

        $sort = 0;

        foreach ($catalog as $code => $entry) {
            $sort += 10;

            $input = (array) $request->input("channels.{$code}", []);
            $isActive = filter_var($input['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $channel = PaymentChannel::query()
                ->where('kost_id', $kost->id)
                ->where('type', $entry['type'])
                ->whereRaw('LOWER(provider) = ?', [strtolower($entry['provider'])])
                ->first();

            if (! $isActive && $channel === null) {
                continue;
            }

            if ($isActive) {
                $missing = [];

                if ($entry['type'] === PaymentChannelType::Qris->value) {
                    if (! $request->hasFile("channels.{$code}.qr") && ! $channel?->qr_path) {
                        $missing["channels.{$code}.qr"] = 'Unggah gambar QRIS untuk mengaktifkan pembayaran QRIS.';
                    }
                } else {
                    if (blank($input['account_number'] ?? null)) {
                        $missing["channels.{$code}.account_number"] = 'Nomor rekening wajib diisi saat penyedia diaktifkan.';
                    }

                    if (blank($input['account_name'] ?? null)) {
                        $missing["channels.{$code}.account_name"] = 'Nama pemilik wajib diisi saat penyedia diaktifkan.';
                    }
                }

                if ($missing !== []) {
                    throw ValidationException::withMessages($missing);
                }
            }

            $channel ??= new PaymentChannel([
                'kost_id' => $kost->id,
                'type' => $entry['type'],
                'provider' => $entry['provider'],
            ]);

            $channel->fill([
                'label' => $entry['label'],
                'is_active' => $isActive,
                'sort_order' => $sort,
            ]);

            if ($entry['type'] === PaymentChannelType::Qris->value) {
                if ($request->hasFile("channels.{$code}.qr")) {
                    if ($channel->qr_path) {
                        Storage::disk('local')->delete($channel->qr_path);
                    }

                    $channel->qr_path = $request->file("channels.{$code}.qr")->store('payment-qris/'.$kost->id, 'local');
                }
            } else {
                $channel->account_number = $input['account_number'] ?? null;
                $channel->account_name = $input['account_name'] ?? null;
            }

            $channel->save();
        }

        return redirect()
            ->route('manage.kosts.channels.index', $kost)
            ->with('status', 'Metode pembayaran disimpan.');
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
