<?php

namespace App\Models;

use App\Enums\GenderPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kost extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'address',
        'description',
        'is_public',
        'gender_policy',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'gender_policy' => GenderPolicy::class,
        ];
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'kost_managers')->withTimestamps();
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function sharedFacilities(): HasMany
    {
        return $this->hasMany(SharedFacility::class);
    }

    public function personalServices(): HasMany
    {
        return $this->hasMany(PersonalService::class);
    }

    public function fieldDefinitions(): HasMany
    {
        return $this->hasMany(ResidentFieldDefinition::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentChannels(): HasMany
    {
        return $this->hasMany(PaymentChannel::class);
    }

    public function imports(): HasMany
    {
        return $this->hasMany(Import::class);
    }
}
