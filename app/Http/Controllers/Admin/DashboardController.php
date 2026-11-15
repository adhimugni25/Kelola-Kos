<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanOrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\PlanOrder;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $expiringSubscriptions = KostSubscription::query()
            ->with('kost')
            ->where('ends_on', '>=', today())
            ->where('ends_on', '<=', today()->addDays(30))
            ->orderBy('ends_on')
            ->get();

        $withoutSubscription = Kost::query()
            ->whereDoesntHave(
                'subscriptions',
                fn ($query) => $query->where('ends_on', '>=', today()),
            )
            ->orderBy('name')
            ->get();

        $counts = [
            'submittedOrders' => PlanOrder::query()
                ->where('status', PlanOrderStatus::Submitted->value)
                ->count(),
            'kosts' => Kost::query()->count(),
            'managers' => User::query()
                ->where('role', UserRole::Manager)
                ->count(),
            'attention' => $expiringSubscriptions->count() + $withoutSubscription->count(),
        ];

        $ordersByDay = PlanOrder::query()
            ->where('created_at', '>=', today()->subDays(6)->startOfDay())
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $ordersTrend = collect(range(6, 0))
            ->map(fn (int $daysAgo) => (int) ($ordersByDay[today()->subDays($daysAgo)->toDateString()] ?? 0))
            ->all();

        $trendMax = max(1, max($ordersTrend));
        $lastIndex = count($ordersTrend) - 1;
        $trendPoints = collect($ordersTrend)
            ->map(function (int $total, int $index) use ($trendMax, $lastIndex): string {
                $x = $lastIndex === 0 ? 50 : ($index / $lastIndex) * 100;
                $y = 32 - ($total / $trendMax) * 26;

                return round($x, 1).','.round($y, 1);
            })
            ->implode(' ');

        $subscriptionHealth = $counts['kosts'] > 0
            ? (int) round((($counts['kosts'] - $counts['attention']) / $counts['kosts']) * 100)
            : 100;

        return view('admin.dashboard', [
            'counts' => $counts,
            'recentOrders' => PlanOrder::query()
                ->with('paymentChannel')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'expiringSubscriptions' => $expiringSubscriptions,
            'withoutSubscription' => $withoutSubscription->take(5),
            'ordersTrend' => $ordersTrend,
            'ordersThisWeek' => array_sum($ordersTrend),
            'trendPoints' => $trendPoints,
            'subscriptionHealth' => max(0, min(100, $subscriptionHealth)),
        ]);
    }
}
