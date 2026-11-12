<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KostSubscription extends Model
{
    protected $fillable = [
        'kost_id',
        'plan_order_id',
        'plan_months',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'status' => SubscriptionStatus::class,
        'plan_months' => 'integer',
    ];

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function planOrder(): BelongsTo
    {
        return $this->belongsTo(PlanOrder::class);
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active
            && $this->ends_on->gte(today());
    }
}
