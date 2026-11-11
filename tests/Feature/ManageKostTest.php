<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageKostTest extends TestCase
{
    use RefreshDatabase;

    private function manager(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::Manager,
        ], $attributes));
    }

    private function kost(User $manager, array $attributes = []): Kost
    {
        $kost = Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'female',
            'is_public' => true,
        ], $attributes));

        $kost->managers()->attach($manager);

        return $kost;
    }

    public function test_manager_without_kost_sees_onboarding_and_can_create_first_kost(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->get('/manage')->assertOk()->assertSee('Tambah kos pertama');

        $this->actingAs($manager)->post('/manage/kosts', [
            'name' => 'Kos Melati',
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'female',
            'is_public' => '1',
        ])->assertRedirect();

        $kost = Kost::where('name', 'Kos Melati')->firstOrFail();

        $this->assertSame('female', $kost->gender_policy->value);
        $this->assertDatabaseHas('kost_managers', [
            'kost_id' => $kost->id,
            'user_id' => $manager->id,
        ]);
    }

    public function test_manager_cannot_open_kost_owned_by_another_manager(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostB = $this->kost($managerB);

        $this->actingAs($managerA)
            ->get("/manage/kosts/{$kostB->id}")
            ->assertNotFound();
    }

    public function test_super_admin_has_no_operational_kost_access(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($superAdmin)
            ->get("/manage/kosts/{$kost->id}")
            ->assertForbidden();
    }

    public function test_manager_keeps_room_code_as_typed_and_rejects_duplicate(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/rooms", [
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', [
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
        ]);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/rooms", [
            'code' => 'A1-1',
            'price_monthly' => 800000,
            'status' => 'available',
        ])->assertSessionHasErrors('code');

        $this->assertSame(1, Room::where('kost_id', $kost->id)->count());
    }

    public function test_manager_updates_kost_profile_and_visibility(): void
    {        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->put("/manage/kosts/{$kost->id}", [
            'name' => 'Kos Melati Baru',
            'address' => 'Jl. Baru 2',
            'gender_policy' => 'mixed',
            'is_public' => '0',
            'bank_name' => 'BRI',
            'bank_account_name' => 'Siti',
            'bank_account_number' => '1234567890',
        ])->assertRedirect("/manage/kosts/{$kost->id}");

        $kost->refresh();

        $this->assertSame('Kos Melati Baru', $kost->name);
        $this->assertSame('mixed', $kost->gender_policy->value);
        $this->assertFalse($kost->is_public);
        $this->assertSame('BRI', $kost->bank_name);
    }

    public function test_manager_pages_render(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $room = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);
        $room->facilities()->create(['name' => 'AC']);

        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}")->assertOk()->assertSee('Kos Melati');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/edit")->assertOk()->assertSee('Rekening pembayaran');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/rooms")->assertOk()->assertSee('A1-1');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/rooms/create")->assertOk()->assertSee('Tambah kamar');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/rooms/{$room->id}/edit")->assertOk()->assertSee('AC');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/facilities")->assertOk()->assertSee('Fasilitas umum');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/fields")->assertOk()->assertSee('Form penghuni');
    }
}
