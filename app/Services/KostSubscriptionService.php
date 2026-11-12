<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\KostSubscription;
use App\Models\PlanOrder;

class KostSubscriptionService
{
    public function startForOrder(PlanOrder $order): KostSubscription
    {
        if ($order->subscription()->exists()) {
            return $order->subscription()->firstOrFail();
        }

        $kost = $order->kost;
        abort_if($kost === null, 404);

        $startsOn = today();
        $latest = $kost->subscriptions()->orderByDesc('ends_on')->first();

        if ($latest !== null && $latest->ends_on->gte(today())) {
            $startsOn = $latest->ends_on->copy()->addDay();
            $latest->update(['status' => SubscriptionStatus::Expired]);
        }

        $endsOn = $startsOn->copy()->addMonthsNoOverflow($order->plan_months)->subDay();

        return $kost->subscriptions()->create([
            'plan_order_id' => $order->id,
            'plan_months' => $order->plan_months,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'status' => SubscriptionStatus::Active,
        ]);
    }
}
