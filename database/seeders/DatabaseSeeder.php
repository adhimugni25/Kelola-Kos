<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = config('kelola.super_admin.email');
        $password = config('kelola.super_admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('Super admin dilewati: SUPER_ADMIN_EMAIL dan SUPER_ADMIN_PASSWORD belum diisi.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('kelola.super_admin.name'),
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'email_verified_at' => now(),
            ],
        );
    }
}
