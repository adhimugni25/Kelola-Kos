<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KostLocationTest extends TestCase
{
    use RefreshDatabase;

    private function profile(): array
    {
        return ['name' => 'Kos lokasi', 'address' => 'Jakarta', 'gender_policy' => 'mixed'];
    }

    private function ownedKost(User $manager): Kost
    {
        $kost = Kost::create($this->profile() + ['slug' => 'kos-'.uniqid()]);
        $kost->managers()->attach($manager);

        return $kost;
    }

    public function test_manager_can_save_clear_and_preserve_coordinates(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->ownedKost($manager);
        $url = route('manage.kosts.update', $kost);

        $this->actingAs($manager)->put($url, $this->profile() + ['latitude' => -6.2, 'longitude' => 106.8166667])->assertSessionHasNoErrors();
        $this->assertEquals(-6.2, $kost->fresh()->latitude);
        $this->assertEquals(106.8166667, $kost->fresh()->longitude);
        $this->put($url, $this->profile())->assertSessionHasNoErrors();
        $this->assertEquals(-6.2, $kost->fresh()->latitude);
        $this->put($url, $this->profile() + ['latitude' => null, 'longitude' => null])->assertSessionHasNoErrors();
        $this->assertNull($kost->fresh()->latitude);
        $this->assertNull($kost->fresh()->longitude);
    }

    public function test_partial_non_numeric_and_outside_indonesia_coordinates_are_rejected(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->ownedKost($manager);
        $this->actingAs($manager);

        foreach ([
            ['latitude' => -6.2],
            ['longitude' => 106.8],
            ['latitude' => 'invalid', 'longitude' => 106.8],
            ['latitude' => -12, 'longitude' => 106.8],
            ['latitude' => 7, 'longitude' => 106.8],
            ['latitude' => -6, 'longitude' => 0],
            ['latitude' => -6, 'longitude' => 142],
        ] as $coordinates) {
            $this->put(route('manage.kosts.update', $kost), $this->profile() + $coordinates)->assertSessionHasErrors();
        }
    }

    public function test_another_manager_cannot_update_location(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Manager]);
        $other = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->ownedKost($owner);

        $this->actingAs($other)->put(route('manage.kosts.update', $kost), $this->profile() + ['latitude' => -6.2, 'longitude' => 106.8])->assertNotFound();
    }

    public function test_one_sided_null_cannot_break_a_saved_coordinate_pair(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->ownedKost($manager);
        $kost->update(['latitude' => -6.2, 'longitude' => 106.8]);

        foreach (['latitude', 'longitude'] as $field) {
            $this->actingAs($manager)->put(route('manage.kosts.update', $kost), $this->profile() + [$field => null])
                ->assertSessionHasErrors();
            $this->assertEquals(-6.2, $kost->fresh()->latitude);
            $this->assertEquals(106.8, $kost->fresh()->longitude);
        }
    }

    public function test_location_form_has_manual_fallback_and_publication_notice(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = $this->ownedKost($manager);

        $this->actingAs($manager)->get(route('manage.kosts.edit', $kost))
            ->assertOk()->assertSee('data-location-picker', false)
            ->assertSee('name="latitude"', false)->assertSee('name="longitude"', false)
            ->assertSee('OpenStreetMap')->assertSee('lokasi kos publik');
    }
}
