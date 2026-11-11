<?php

namespace App\Models;

use App\Enums\LeaseStatus;
use App\Enums\PayMode;
use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Lease extends Model
{
    protected $fillable = [
        'kost_id',
        'room_id',
        'resident_id',
        'start_date',
        'end_date',
        'duration_months',
        'pay_mode',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_months' => 'integer',
            'pay_mode' => PayMode::class,
            'status' => LeaseStatus::class,
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function activate(): void
    {
        DB::transaction(function (): void {
            $this->update(['status' => LeaseStatus::Active]);
            $this->room()->update(['status' => RoomStatus::Occupied]);
        });
    }

    public function end(): void
    {
        DB::transaction(function (): void {
            $this->update(['status' => LeaseStatus::Ended]);

            $hasOtherActiveLease = $this->room->leases()
                ->where('status', LeaseStatus::Active->value)
                ->whereKeyNot($this->id)
                ->exists();

            if (! $hasOtherActiveLease) {
                $this->room()->update(['status' => RoomStatus::Available]);
            }
        });
    }
}
