<?php

namespace App\Models;

use App\Enums\PlanOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PlanOrder extends Model
{
    protected $fillable = [
        'code',
        'plan_months',
        'plan_label',
        'amount',
        'full_name',
        'email',
        'phone',
        'kost_name',
        'kost_address',
        'note',
        'payment_channel_id',
        'method',
        'proof_path',
        'status',
        'reject_reason',
        'reviewed_by',
        'reviewed_at',
        'user_id',
        'kost_id',
    ];

    protected $casts = [
        'status' => PlanOrderStatus::class,
        'plan_months' => 'integer',
        'amount' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function paymentChannel(): BelongsTo
    {
        return $this->belongsTo(PaymentChannel::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(KostSubscription::class);
    }
}
