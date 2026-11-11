<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceSubscription extends Model
{
    protected $fillable = [
        'kost_id',
        'resident_id',
        'personal_service_id',
        'start_month',
        'end_month',
    ];

    protected function casts(): array
    {
        return [
            'start_month' => 'date',
            'end_month' => 'date',
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(PersonalService::class, 'personal_service_id');
    }
}
