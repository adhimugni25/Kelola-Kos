<?php

namespace App\Http\Controllers\Resident;

use App\Enums\LeaseStatus;
use App\Http\Controllers\Controller;
use App\Models\PersonalService;
use App\Models\Resident;
use App\Models\ServiceSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'personal_service_id' => ['required', 'integer', Rule::exists('personal_services', 'id')],
        ]);

        $service = PersonalService::findOrFail($data['personal_service_id']);
        $profile = $this->profileFor($service->kost_id);

        abort_unless($profile && $service->is_active, 404);

        $hasLease = $profile->leases()
            ->whereIn('status', [LeaseStatus::Pending->value, LeaseStatus::Active->value])
            ->exists();

        if (! $hasLease) {
            return back()->withErrors([
                'subscription' => 'Langganan hanya bisa dipesan setelah punya sewa.',
            ]);
        }

        $start = now()->startOfMonth()->addMonth();

        $exists = $profile->subscriptions()
            ->where('personal_service_id', $service->id)
            ->whereDate('start_month', $start)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'subscription' => 'Langganan untuk bulan depan sudah ada.',
            ]);
        }

        $profile->subscriptions()->create([
            'kost_id' => $service->kost_id,
            'personal_service_id' => $service->id,
            'start_month' => $start,
        ]);

        return back()->with('status', 'Langganan '.$service->name.' dimulai bulan depan.');
    }

    public function stop(ServiceSubscription $subscription): RedirectResponse
    {
        $subscription->load('resident', 'service');

        abort_unless($subscription->resident->user_id === auth()->id(), 404);

        if ($subscription->end_month !== null) {
            return back()->with('status', 'Langganan ini sudah dijadwalkan berhenti.');
        }

        $nextMonth = now()->startOfMonth()->addMonth();

        if ($subscription->start_month->greaterThanOrEqualTo($nextMonth)) {
            $name = $subscription->service->name;
            $subscription->delete();

            return back()->with('status', 'Langganan '.$name.' dibatalkan.');
        }

        $subscription->update(['end_month' => $nextMonth]);

        return back()->with('status', 'Langganan '.$subscription->service->name.' berhenti bulan depan.');
    }

    private function profileFor(int $kostId): ?Resident
    {
        return Resident::query()
            ->where('kost_id', $kostId)
            ->where('user_id', auth()->id())
            ->first();
    }
}
