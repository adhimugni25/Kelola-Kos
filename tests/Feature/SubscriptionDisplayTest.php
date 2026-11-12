<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function kostWithManager(): Kost
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $kost = Kost::create([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        $kost->managers()->attach($manager);

        return $kost;
    }

    public function test_manager_sees_subscription_end_and_expiry_reminder(): void
    {
        $kost = $this->kostWithManager();
        $manager = $kost->managers->first();

        KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonths(2),
            'ends_on' => today()->addDays(10),
            'status' => 'active',
        ]);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}")
            ->assertOk()
            ->assertSee('Aktif sampai')
            ->assertSee(today()->addDays(10)->format('d/m/Y'))
            ->assertSee('Segera berakhir');
    }

    public function test_expired_subscription_does_not_block_access(): void
    {
        $kost = $this->kostWithManager();
        $manager = $kost->managers->first();

        KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonths(3),
            'ends_on' => today()->subDay(),
            'status' => 'active',
        ]);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}")
            ->assertOk()
            ->assertSee('Langganan berakhir');
    }

    public function test_super_admin_sees_kost_subscription_list(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $kost = $this->kostWithManager();
        $manager = $kost->managers->first();

        KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonths(2),
            'ends_on' => today()->addDays(10),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get('/admin/kosts')
            ->assertOk()
            ->assertSee($kost->name)
            ->assertSee(today()->addDays(10)->format('d/m/Y'));

        $this->actingAs($manager)->get('/admin/kosts')->assertForbidden();
    }

    public function test_two_managers_can_open_the_same_kost(): void
    {
        $kost = $this->kostWithManager();
        $second = User::factory()->create(['role' => 'manager']);
        $kost->managers()->attach($second);

        $this->actingAs($second)
            ->get("/manage/kosts/{$kost->id}")
            ->assertOk()
            ->assertSee($kost->name);
    }
}
