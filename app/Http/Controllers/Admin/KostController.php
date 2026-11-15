<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KostController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $subscriptionStatus = (string) $request->query('subscription_status', '');

        return view('admin.kosts.index', [
            'search' => $search,
            'subscriptionStatus' => $subscriptionStatus,
            'kosts' => Kost::query()
                ->with(['managers', 'subscriptions'])
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhereHas('managers', fn ($query) => $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                }))
                ->when($subscriptionStatus === 'active', fn ($query) => $query->whereHas('subscriptions', fn ($subscription) => $subscription->where('ends_on', '>=', today())))
                ->when($subscriptionStatus === 'expired', fn ($query) => $query->whereDoesntHave('subscriptions', fn ($subscription) => $subscription->where('ends_on', '>=', today())))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }
}
