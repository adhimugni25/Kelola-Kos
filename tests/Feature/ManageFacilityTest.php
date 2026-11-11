<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\PersonalService;
use App\Models\Resident;
use App\Models\ResidentFieldValue;
use App\Models\SharedFacility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageFacilityTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::factory()->create(['role' => UserRole::Manager]);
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

    public function test_manager_creates_shared_facility_and_personal_service(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/facilities", [
            'name' => 'Musala',
            'note' => 'Gratis',
        ])->assertRedirect("/manage/kosts/{$kost->id}/facilities");

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/services", [
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'note' => 'Voucher bulanan',
            'is_active' => '1',
        ])->assertRedirect("/manage/kosts/{$kost->id}/facilities");

        $this->assertDatabaseHas('shared_facilities', [
            'kost_id' => $kost->id,
            'name' => 'Musala',
        ]);

        $this->assertDatabaseHas('personal_services', [
            'kost_id' => $kost->id,
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/facilities")
            ->assertOk()
            ->assertSee('Musala')
            ->assertSee('WiFi');
    }

    public function test_manager_updates_and_deletes_own_facility(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $facility = SharedFacility::create([
            'kost_id' => $kost->id,
            'name' => 'Parkir',
        ]);

        $this->actingAs($manager)->put("/manage/kosts/{$kost->id}/facilities/{$facility->id}", [
            'name' => 'Parkir Motor',
            'note' => 'Gratis',
        ])->assertRedirect();

        $this->assertSame('Parkir Motor', $facility->fresh()->name);

        $this->actingAs($manager)->delete("/manage/kosts/{$kost->id}/facilities/{$facility->id}")
            ->assertRedirect();

        $this->assertNull($facility->fresh());
    }

    public function test_manager_cannot_touch_another_kosts_facility(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);

        $facility = SharedFacility::create(['kost_id' => $kostB->id, 'name' => 'Musala']);
        $service = PersonalService::create([
            'kost_id' => $kostB->id,
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($managerA)
            ->put("/manage/kosts/{$kostA->id}/facilities/{$facility->id}", ['name' => 'Curang'])
            ->assertNotFound();

        $this->actingAs($managerA)
            ->delete("/manage/kosts/{$kostA->id}/services/{$service->id}")
            ->assertNotFound();

        $this->assertSame('Musala', $facility->fresh()->name);
        $this->assertNotNull($service->fresh());
    }

    public function test_manager_creates_resident_form_field_and_key_is_unique_per_kost(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/fields", [
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
            'is_required' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('resident_field_definitions', [
            'kost_id' => $kost->id,
            'key' => 'nik',
            'is_required' => true,
        ]);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/fields", [
            'key' => 'nik',
            'label' => 'NIK lagi',
            'type' => 'text',
        ])->assertSessionHasErrors('key');

        $this->assertSame(1, $kost->fieldDefinitions()->count());
    }

    public function test_same_field_key_is_allowed_in_a_different_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA);
        $kostB = $this->kost($managerB, ['slug' => 'kos-b-'.uniqid()]);

        $this->actingAs($managerA)->post("/manage/kosts/{$kostA->id}/fields", [
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
        ])->assertRedirect();

        $this->actingAs($managerB)->post("/manage/kosts/{$kostB->id}/fields", [
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
        ])->assertRedirect();

        $this->assertSame(1, $kostA->fieldDefinitions()->where('key', 'nik')->count());
        $this->assertSame(1, $kostB->fieldDefinitions()->where('key', 'nik')->count());
    }

    public function test_field_with_answers_cannot_be_deleted(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $field = $kost->fieldDefinitions()->create([
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
        ]);
        $resident = Resident::create([
            'kost_id' => $kost->id,
            'full_name' => 'Budi',
            'phone' => '08123',
            'email' => 'budi@example.test',
        ]);

        ResidentFieldValue::create([
            'resident_id' => $resident->id,
            'field_definition_id' => $field->id,
            'value' => '3171000000000001',
        ]);

        $this->actingAs($manager)
            ->delete("/manage/kosts/{$kost->id}/fields/{$field->id}")
            ->assertSessionHasErrors('field');

        $this->assertNotNull($field->fresh());
    }
}
