<?php

namespace Tests\Feature;

use App\Enums\PlanOrderStatus;
use App\Models\AccountActivation;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\PlanOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanOrderTest extends TestCase
{
    use RefreshDatabase;

    private function kost(string $name = 'Kos Melati'): Kost
    {
        return Kost::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
    }

    public function test_plan_order_and_subscription_relations(): void
    {
        $kost = $this->kost();

        $order = PlanOrder::create([
            'code' => Str::random(32),
            'plan_months' => 3,
            'plan_label' => '3 bulan',
            'amount' => 450000,
            'full_name' => 'Siti',
            'email' => 'siti@example.test',
            'phone' => '08123456789',
            'kost_name' => 'Kos Melati',
            'kost_address' => 'Jl. Melati 1',
            'status' => 'pending_payment',
            'kost_id' => $kost->id,
        ]);

        $subscription = KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_order_id' => $order->id,
            'plan_months' => 3,
            'starts_on' => today(),
            'ends_on' => today()->addMonthsNoOverflow(3)->subDay(),
            'status' => 'active',
        ]);

        $activation = AccountActivation::create([
            'user_id' => User::factory()->create()->id,
            'token_hash' => hash('sha256', 'token'),
            'expires_at' => now()->addDays(7),
        ]);

        $this->assertSame(PlanOrderStatus::PendingPayment, $order->status);
        $this->assertSame(450000, $order->amount);
        $this->assertTrue($order->subscription->is($subscription));
        $this->assertTrue($subscription->isActive());
        $this->assertTrue($kost->currentSubscription()->is($subscription));
        $this->assertTrue($activation->isUsable());
    }

    public function test_expired_subscription_is_not_current_but_stays_latest(): void
    {
        $kost = $this->kost();

        $expired = KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonths(6),
            'ends_on' => today()->subMonth(),
            'status' => 'expired',
        ]);

        $this->assertNull($kost->currentSubscription());
        $this->assertTrue($kost->latestSubscription()->is($expired));
        $this->assertFalse($expired->isActive());
    }

    public function test_activation_is_not_usable_when_used_or_expired(): void
    {
        $user = User::factory()->create();

        $used = AccountActivation::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', 'used-token'),
            'expires_at' => now()->addDay(),
            'used_at' => now(),
        ]);

        $expired = AccountActivation::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', 'expired-token'),
            'expires_at' => now()->subDay(),
        ]);

        $this->assertFalse($used->isUsable());
        $this->assertFalse($expired->isUsable());
    }
}
