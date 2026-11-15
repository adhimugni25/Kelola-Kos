<?php

namespace Tests\Feature;

use App\Enums\PlanOrderStatus;
use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\PlanOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    private function order(Kost $kost, PlanOrderStatus $status, string $name = 'Siti'): PlanOrder
    {
        return PlanOrder::create([
            'code' => Str::random(32),
            'plan_months' => 3,
            'plan_label' => '3 bulan',
            'amount' => 450000,
            'full_name' => $name,
            'email' => Str::slug($name).'@example.test',
            'phone' => '08123456789',
            'kost_name' => $kost->name,
            'kost_address' => $kost->address,
            'status' => $status,
            'kost_id' => $kost->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_manager_cannot_open_admin_dashboard(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $this->actingAs($manager)->get('/admin')->assertForbidden();
    }

    public function test_super_admin_sees_summary_pending_orders_and_subscription_alerts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $kost = $this->kost();
        $kost->managers()->attach($manager);

        $order = $this->order($kost, PlanOrderStatus::Submitted, 'Siti');

        KostSubscription::create([
            'kost_id' => $kost->id,
            'plan_months' => 3,
            'starts_on' => today()->subMonths(2),
            'ends_on' => today()->addDays(10),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Ringkasan sistem')
            ->assertSee('Pesanan menunggu konfirmasi')
            ->assertSee('Tinjau pesanan')
            ->assertSee('Siti')
            ->assertSee($order->code)
            ->assertSee('Segera berakhir')
            ->assertSee('Akun pengelola');
    }
}
