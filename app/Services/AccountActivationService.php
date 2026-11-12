<?php

namespace App\Services;

use App\Models\AccountActivation;
use App\Models\User;
use Illuminate\Support\Str;

class AccountActivationService
{
    public function issue(User $user): string
    {
        AccountActivation::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $raw = Str::random(64);

        AccountActivation::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addDays((int) config('kelola.activation_expire_days')),
        ]);

        return $raw;
    }

    public function find(string $raw): ?AccountActivation
    {
        return AccountActivation::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $raw))
            ->first();
    }

    public function consume(AccountActivation $activation, string $password): void
    {
        $activation->user->forceFill([
            'password' => $password,
            'email_verified_at' => now(),
        ])->save();

        $activation->update(['used_at' => now()]);
    }
}
