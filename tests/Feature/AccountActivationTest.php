<?php

namespace Tests\Feature;

use App\Enums\PlanOrderStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AccountActivation;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\PlanOrder;
use App\Models\User;
use App\Services\AccountActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountActivationTest extends TestCase
{
    use RefreshDatabase;

    private function managerWithKost(): array
    {
        $kost = Kost::create([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => false,
        ]);

        $manager = User::factory()->create([
            'role' => 'manager',
            'email' => 'siti@example.test',
            'email_verified_at' => null,
        ]);

        $manager->kosts()->attach($kost);

        return [$manager, $kost];
    }

    private function approvedOrder(User $manager, Kost $kost): PlanOrder
    {
        return PlanOrder::create([
            'code' => Str::random(32),
            'plan_months' => 3,
            'plan_label' => '3 bulan',
            'amount' => 450000,
            'full_name' => $manager->name,
            'email' => $manager->email,
            'phone' => '08123456789',
            'kost_name' => $kost->name,
            'kost_address' => $kost->address,
            'status' => PlanOrderStatus::Approved,
            'user_id' => $manager->id,
            'kost_id' => $kost->id,
        ]);
    }

    public function test_activation_sets_password_verifies_email_and_starts_subscription(): void
    {
        [$manager, $kost] = $this->managerWithKost();
        $this->approvedOrder($manager, $kost);

        $raw = app(AccountActivationService::class)->issue($manager);

        $this->post("/aktivasi/{$raw}", [
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('SandiBaru123', $manager->fresh()->password));
        $this->assertNotNull($manager->fresh()->email_verified_at);

        $subscription = $kost->currentSubscription();

        $this->assertNotNull($subscription);
        $this->assertSame(today()->toDateString(), $subscription->starts_on->toDateString());
        $this->assertSame(today()->addMonthsNoOverflow(3)->subDay()->toDateString(), $subscription->ends_on->toDateString());
    }

    public function test_activation_token_is_single_use_and_expires(): void
    {
        [$manager, $kost] = $this->managerWithKost();
        $this->approvedOrder($manager, $kost);

        $raw = app(AccountActivationService::class)->issue($manager);

        $this->post("/aktivasi/{$raw}", [
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect('/login');

        $this->post("/aktivasi/{$raw}", [
            'password' => 'SandiLain123',
            'password_confirmation' => 'SandiLain123',
        ])->assertNotFound();

        $expiredRaw = app(AccountActivationService::class)->issue($manager);

        AccountActivation::where('user_id', $manager->id)->latest('id')->first()
            ->update(['expires_at' => now()->subDay()]);

        $this->get("/aktivasi/{$expiredRaw}")->assertNotFound();
    }

    public function test_renewal_starts_after_current_subscription_ends(): void
    {
        [$manager, $kost] = $this->managerWithKost();
        $this->approvedOrder($manager, $kost);

        $current = KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonth(),
            'ends_on' => today()->addDays(10),
            'status' => 'active',
        ]);

        $raw = app(AccountActivationService::class)->issue($manager);

        $this->post("/aktivasi/{$raw}", [
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect('/login');

        $subscription = $kost->fresh()->currentSubscription();

        $this->assertNotNull($subscription);
        $this->assertSame(today()->addDays(11)->toDateString(), $subscription->starts_on->toDateString());
        $this->assertSame(SubscriptionStatus::Expired, $current->fresh()->status);
    }

    public function test_activation_rejects_weak_password(): void
    {
        [$manager, $kost] = $this->managerWithKost();
        $this->approvedOrder($manager, $kost);

        $raw = app(AccountActivationService::class)->issue($manager);

        $this->post("/aktivasi/{$raw}", [
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->assertNotNull(AccountActivation::where('user_id', $manager->id)->whereNull('used_at')->first());
    }
}
