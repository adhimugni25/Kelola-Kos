<?php

namespace App\Services;

use App\Enums\PlanOrderStatus;
use App\Models\Kost;
use App\Models\PlanOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanOrderApproval
{
    public function approve(PlanOrder $order, User $reviewer): ?PlanOrder
    {
        return DB::transaction(function () use ($order, $reviewer): ?PlanOrder {
            $locked = PlanOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PlanOrderStatus::Approved) {
                return null;
            }

            if ($locked->status !== PlanOrderStatus::Submitted) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan belum memiliki bukti pembayaran.',
                ]);
            }

            $kost = Kost::create([
                'name' => $locked->kost_name,
                'slug' => Kost::uniqueSlug($locked->kost_name),
                'address' => $locked->kost_address,
                'gender_policy' => 'mixed',
                'is_public' => false,
            ]);

            $locked->update([
                'status' => PlanOrderStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'reject_reason' => null,
                'kost_id' => $kost->id,
            ]);

            app(KostSubscriptionService::class)->startForOrder($locked->refresh());

            return $locked->refresh();
        });
    }

    public function reject(PlanOrder $order, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($order, $reviewer, $reason): void {
            $locked = PlanOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PlanOrderStatus::Submitted) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini sudah ditinjau.',
                ]);
            }

            $locked->update([
                'status' => PlanOrderStatus::Rejected,
                'reject_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        });
    }
}
