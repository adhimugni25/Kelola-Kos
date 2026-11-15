<?php

namespace Tests\Feature;

use App\Models\Kost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_only_exposes_public_locations_with_current_subscriptions(): void
    {
        $this->travelTo(now()->startOfDay());
        $make = function (array $attributes = [], array $subscription = []): Kost {
            $kost = Kost::create(array_merge([
                'name' => 'Kos lokasi', 'slug' => 'lokasi-'.uniqid(), 'address' => 'Jakarta',
                'gender_policy' => 'mixed', 'is_public' => true, 'latitude' => -6.2, 'longitude' => 106.8,
            ], $attributes));
            $kost->subscriptions()->create(array_merge([
                'plan_months' => 3, 'starts_on' => today(), 'ends_on' => today(), 'status' => 'active',
            ], $subscription));

            return $kost;
        };
        $eligible = $make();
        $eligible->subscriptions()->create(['plan_months' => 3, 'starts_on' => today(), 'ends_on' => today()->addMonth(), 'status' => 'active']);
        $make(['is_public' => false]);
        $make(['latitude' => null]);
        $make(['longitude' => null]);
        $make(['longitude' => 0]);
        $make(['latitude' => 12]);
        $make([], ['starts_on' => today()->addDay(), 'ends_on' => today()->addMonth()]);
        $make([], ['starts_on' => today()->subMonth(), 'ends_on' => today()->subDay()]);
        $make([], ['status' => 'expired']);

        $this->get('/')->assertOk()->assertViewHas('partnerLocations', function ($locations) use ($eligible): bool {
            $this->assertCount(1, $locations);
            $this->assertSame([
                'name' => $eligible->name, 'address' => $eligible->address,
                'latitude' => -6.2, 'longitude' => 106.8,
                'url' => route('public.kosts.show', $eligible),
            ], $locations->first());

            return true;
        });
    }
}
