<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function kosts(): BelongsToMany
    {
        return $this->belongsToMany(Kost::class, 'kost_managers')->withTimestamps();
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function planOrders(): HasMany
    {
        return $this->hasMany(PlanOrder::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isResident(): bool
    {
        return $this->role === UserRole::Resident;
    }

    public function homeUrl(): string
    {
        return match ($this->role) {
            UserRole::SuperAdmin => route('admin.managers.index'),
            UserRole::Manager => route('manage.dashboard'),
            UserRole::Resident => route('resident.dashboard'),
        };
    }
}
