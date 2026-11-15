<?php

namespace App\Http\Controllers\Manage;

use App\Enums\InvoiceStatus as InvoiceStatusEnum;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KostController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $data['slug'] = Kost::uniqueSlug($data['name']);
        $data['is_public'] = $request->boolean('is_public');

        $kost = Kost::create($data);
        $kost->managers()->attach($request->user());

        return redirect()
            ->route('manage.kosts.show', $kost)
            ->with('status', 'Kos berhasil dibuat.');
    }

    public function show(Kost $kost): View
    {
        $kost->loadCount([
            'rooms',
            'rooms as occupied_rooms_count' => fn ($query) => $query->where('status', 'occupied'),
        ]);

        return view('manage.kosts.show', [
            'kost' => $kost,
            'subscription' => $kost->currentSubscription(),
            'latestSubscription' => $kost->latestSubscription(),
            'unpaidInvoices' => $kost->invoices()->whereIn('status', [
                InvoiceStatusEnum::Unpaid->value,
                InvoiceStatusEnum::PendingReview->value,
            ])->count(),
            'pendingPayments' => $kost->payments()
                ->where('status', PaymentStatus::Submitted->value)
                ->count(),
            'activeChannels' => $kost->paymentChannels()
                ->where('is_active', true)
                ->count(),
            'recentPayments' => $kost->payments()
                ->with(['resident', 'invoice'])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function edit(Kost $kost): View
    {
        return view('manage.kosts.edit', ['kost' => $kost]);
    }

    public function update(Request $request, Kost $kost): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_public'] = $request->boolean('is_public');

        $kost->update($data);

        return redirect()
            ->route('manage.kosts.show', $kost)
            ->with('status', 'Data kos diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['present_with:longitude', 'nullable', 'required_with:longitude', 'numeric', 'between:-11.5,6.5'],
            'longitude' => ['present_with:latitude', 'nullable', 'required_with:latitude', 'numeric', 'between:94.5,141.5'],
            'description' => ['nullable', 'string', 'max:2000'],
            'gender_policy' => ['required', Rule::in(['female', 'male', 'mixed'])],
            'is_public' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:40'],
        ]);
    }
}
