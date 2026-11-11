<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagerTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    private function kost(array $attributes = []): Kost
    {
        return Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'female',
            'is_public' => true,
        ], $attributes));
    }

    public function test_super_admin_creates_manager_account_linked_to_kost(): void
    {
        $admin = $this->superAdmin();
        $kost = $this->kost();

        $this->actingAs($admin)->post('/admin/managers', [
            'name' => 'Siti Pengelola',
            'email' => 'siti@example.test',
            'password' => 'RahasiaKuat123',
            'kosts' => [$kost->id],
        ])->assertRedirect('/admin/managers');

        $manager = User::where('email', 'siti@example.test')->firstOrFail();

        $this->assertSame(UserRole::Manager, $manager->role);
        $this->assertTrue(Hash::check('RahasiaKuat123', $manager->password));
        $this->assertDatabaseHas('kost_managers', [
            'kost_id' => $kost->id,
            'user_id' => $manager->id,
        ]);
    }

    public function test_manager_email_must_be_unique_and_password_strong(): void
    {
        User::factory()->create([
            'email' => 'siti@example.test',
            'role' => UserRole::Manager,
        ]);

        $this->actingAs($this->superAdmin())->post('/admin/managers', [
            'name' => 'Siti Pengelola',
            'email' => 'siti@example.test',
            'password' => 'pendek',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_super_admin_updates_manager_links_without_touching_password(): void
    {
        $admin = $this->superAdmin();
        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'password' => 'RahasiaKuat123',
        ]);
        $kostA = $this->kost(['name' => 'Kos A']);
        $kostB = $this->kost(['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);

        $manager->kosts()->attach($kostA);

        $this->actingAs($admin)->put("/admin/managers/{$manager->id}", [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'kosts' => [$kostB->id],
        ])->assertRedirect('/admin/managers');

        $manager->refresh();

        $this->assertSame('Nama Baru', $manager->name);
        $this->assertSame('baru@example.test', $manager->email);
        $this->assertTrue(Hash::check('RahasiaKuat123', $manager->password));
        $this->assertSame([$kostB->id], $manager->kosts->pluck('id')->all());
    }

    public function test_manager_cannot_open_super_admin_area(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $this->actingAs($manager)->get('/admin/managers')->assertForbidden();
        $this->actingAs($manager)->post('/admin/managers', [])->assertForbidden();
    }

    public function test_super_admin_has_no_operational_routes(): void
    {
        $admin = $this->superAdmin();
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->kost();
        $kost->managers()->attach($manager);

        $this->actingAs($admin)->get('/manage')->assertForbidden();
        $this->actingAs($admin)->get("/manage/kosts/{$kost->id}/rooms")->assertForbidden();
    }

    public function test_super_admin_cannot_edit_manager_through_other_role_id(): void
    {
        $admin = $this->superAdmin();
        $resident = User::factory()->create(['role' => UserRole::Resident]);

        $this->actingAs($admin)->get("/admin/managers/{$resident->id}/edit")->assertNotFound();
    }

    public function test_admin_manager_pages_render(): void
    {
        $admin = $this->superAdmin();
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $this->kost()->managers()->attach($manager);

        $this->actingAs($admin)->get('/admin/managers')->assertOk()->assertSee('Buat akun pengelola');
        $this->actingAs($admin)->get('/admin/managers/create')->assertOk()->assertSee('Sandi awal');
        $this->actingAs($admin)->get("/admin/managers/{$manager->id}/edit")->assertOk()->assertSee($manager->email);
    }
}
