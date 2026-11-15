<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'kost_id',
        'code',
        'name',
        'price_monthly',
        'status',
        'description',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'status' => RoomStatus::class,
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(RoomFacility::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }
}
