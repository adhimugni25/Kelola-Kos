<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\PaymentChannel;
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

        if (app()->environment('local')) {
            Kost::updateOrCreate(
                ['slug' => 'kos-contoh'],
                [
                    'name' => 'Kos Contoh',
                    'address' => 'Jl. Contoh No. 1',
                    'description' => 'Kos contoh untuk pengembangan lokal.',
                    'gender_policy' => 'mixed',
                    'is_public' => true,
                ],
            );

            PaymentChannel::updateOrCreate(
                ['kost_id' => null, 'label' => 'Contoh Transfer Bank'],
                [
                    'type' => 'bank_transfer',
                    'provider' => 'Bank Contoh',
                    'account_name' => 'Nama Pemilik',
                    'account_number' => '0000000000',
                    'instructions' => 'Kanal contoh. Aktifkan dan ganti data sebelum dipakai.',
                    'is_active' => false,
                    'sort_order' => 0,
                ],
            );
        }
    }
}
