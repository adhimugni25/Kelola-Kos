<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_super_admin_from_config(): void
    {
        config([
            'kelola.super_admin.name' => 'Pemilik Sistem',
            'kelola.super_admin.email' => 'owner@example.test',
            'kelola.super_admin.password' => 'RahasiaKuat123!',
        ]);

        $this->seed();

        $user = User::where('email', 'owner@example.test')->firstOrFail();

        $this->assertSame(UserRole::SuperAdmin, $user->role);
        $this->assertTrue(Hash::check('RahasiaKuat123!', $user->password));
    }

    public function test_seeder_is_skipped_when_credentials_are_missing(): void
    {
        config([
            'kelola.super_admin.email' => null,
            'kelola.super_admin.password' => null,
        ]);

        $this->seed();

        $this->assertSame(0, User::where('role', UserRole::SuperAdmin)->count());
    }
}
