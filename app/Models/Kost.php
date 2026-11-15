<?php

namespace App\Models;

use App\Enums\GenderPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kost extends Model
{
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kos';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    protected $fillable = [
        'name',
        'slug',
        'address',
        'latitude',
        'longitude',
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
            'latitude' => 'float',
            'longitude' => 'float',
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

    public function subscriptions(): HasMany
    {
        return $this->hasMany(KostSubscription::class);
    }

    public function currentSubscription(): ?KostSubscription
    {
        if ($this->relationLoaded('subscriptions')) {
            return $this->subscriptions
                ->filter(fn (KostSubscription $subscription) => $subscription->ends_on->gte(today()))
                ->sortByDesc('ends_on')
                ->first();
        }

        return $this->subscriptions()
            ->where('ends_on', '>=', today())
            ->orderByDesc('ends_on')
            ->first();
    }

    public function latestSubscription(): ?KostSubscription
    {
        if ($this->relationLoaded('subscriptions')) {
            return $this->subscriptions->sortByDesc('ends_on')->first();
        }

        return $this->subscriptions()->orderByDesc('ends_on')->first();
    }

    public function imports(): HasMany
    {
        return $this->hasMany(Import::class);
    }
}
