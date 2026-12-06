<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_label_password_fields_as_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('>Password</label>', false)
            ->assertDontSee('>Sandi</label>', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('>Password</label>', false)
            ->assertSee('Ulangi password')
            ->assertDontSee('Sandi', false);
    }

    public function test_registration_creates_resident_and_ignores_sent_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'password' => 'RahasiaKuat123',
            'password_confirmation' => 'RahasiaKuat123',
            'role' => 'manager',
        ]);

        $response->assertRedirect('/resident');

        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertSame(UserRole::Resident, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_returns_to_intended_room_booking_page(): void
    {
        $this->withSession(['url.intended' => '/resident/book/9?room=42'])
            ->post('/register', [
                'name' => 'Budi',
                'email' => 'budi@example.test',
                'password' => 'RahasiaKuat123',
                'password_confirmation' => 'RahasiaKuat123',
            ])
            ->assertRedirect('/resident/book/9?room=42');
    }

    public function test_resident_login_keeps_intended_room_booking_page(): void
    {
        User::factory()->create([
            'email' => 'penghuni@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Resident,
        ]);

        $this->withSession(['url.intended' => '/resident/book/9?room=42'])
            ->post('/login', [
                'email' => 'penghuni@example.test',
                'password' => 'RahasiaKuat123',
            ])
            ->assertRedirect('/resident/book/9?room=42');
    }

    public function test_non_resident_login_ignores_resident_intended_url(): void
    {
        User::factory()->create([
            'email' => 'pengelola@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Manager,
        ]);

        $this->withSession(['url.intended' => '/resident/book/9?room=42'])
            ->post('/login', [
                'email' => 'pengelola@example.test',
                'password' => 'RahasiaKuat123',
            ])
            ->assertRedirect('/manage');
    }

    public function test_weak_password_is_rejected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'password' => 'rahasia',
            'password_confirmation' => 'rahasia',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);
    }

    public function test_login_redirects_super_admin_to_admin_dashboard(): void
    {
        User::factory()->create([
            'email' => 'owner@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::SuperAdmin,
        ]);

        $this->post('/login', [
            'email' => 'owner@example.test',
            'password' => 'RahasiaKuat123',
        ])->assertRedirect('/admin');
    }

    public function test_login_redirects_manager_and_resident_to_their_home(): void
    {
        User::factory()->create([
            'email' => 'pengelola@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Manager,
        ]);

        $this->post('/login', [
            'email' => 'pengelola@example.test',
            'password' => 'RahasiaKuat123',
        ])->assertRedirect('/manage');

        $this->post('/logout');

        User::factory()->create([
            'email' => 'penghuni@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Resident,
        ]);

        $this->post('/login', [
            'email' => 'penghuni@example.test',
            'password' => 'RahasiaKuat123',
        ])->assertRedirect('/resident');
    }

    public function test_resident_cannot_open_manager_or_admin_area(): void
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);

        $this->actingAs($resident)->get('/manage')->assertForbidden();
        $this->actingAs($resident)->get('/admin/managers')->assertForbidden();
    }

    public function test_manager_cannot_open_super_admin_area(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $this->actingAs($manager)->get('/admin/managers')->assertForbidden();
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $user = User::factory()->create([
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Resident,
        ]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'RahasiaKuat123',
            'password' => 'RahasiaBaru456',
            'password_confirmation' => 'RahasiaBaru456',
        ])->assertRedirect('/resident');

        $this->assertTrue(
            Hash::check('RahasiaBaru456', $user->fresh()->password),
        );
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Resident,
        ]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'SalahSekali123',
            'password' => 'RahasiaBaru456',
            'password_confirmation' => 'RahasiaBaru456',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create([
            'email' => 'budi@example.test',
            'password' => 'RahasiaKuat123',
            'role' => UserRole::Resident,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'budi@example.test',
                'password' => 'SandiSalah123',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'budi@example.test',
            'password' => 'SandiSalah123',
        ])->assertStatus(429);
    }
}
