<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\PersonalService;
use App\Models\Resident;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $profiles = Resident::query()
            ->where('user_id', auth()->id())
            ->with([
                'kost',
                'leases' => fn ($query) => $query->orderByDesc('start_date'),
                'leases.room',
                'subscriptions' => fn ($query) => $query->orderBy('start_month'),
                'subscriptions.service',
                'invoices' => fn ($query) => $query->orderByDesc('period'),
                'invoices.items',
            ])
            ->get();

        $services = PersonalService::query()
            ->whereIn('kost_id', $profiles->pluck('kost_id'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->groupBy('kost_id');

        return view('resident.dashboard', [
            'profiles' => $profiles,
            'services' => $services,
            'nextMonth' => now()->startOfMonth()->addMonth(),
        ]);
    }
}
