<?php

namespace Tests\Feature;

use App\Enums\PlanOrderStatus;
use App\Enums\UserRole;
use App\Mail\PlanOrderApprovedMail;
use App\Mail\PlanOrderReceivedMail;
use App\Mail\PlanOrderRejectedMail;
use App\Models\AccountActivation;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\PaymentChannel;
use App\Models\PlanOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

    private function platformChannel(array $attributes = []): PaymentChannel
    {
        return PaymentChannel::create(array_merge([
            'kost_id' => null,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'account_name' => 'Pemilik Sistem',
            'account_number' => '0000000000',
            'is_active' => true,
            'sort_order' => 1,
        ], $attributes));
    }

    private function orderPayload(PaymentChannel $channel, array $attributes = []): array
    {
        return array_merge([
            'plan_months' => 3,
            'full_name' => 'Siti',
            'email' => 'siti@example.test',
            'phone' => '08123456789',
            'kost_name' => 'Kos Melati',
            'kost_address' => 'Jl. Melati 1',
            'payment_channel_id' => $channel->id,
        ], $attributes);
    }

    private function pendingOrder(): PlanOrder
    {
        return PlanOrder::create([
            'code' => Str::random(32),
            'plan_months' => 3,
            'plan_label' => '3 bulan',
            'amount' => 450000,
            'full_name' => 'Siti',
            'email' => 'siti@example.test',
            'phone' => '08123456789',
            'kost_name' => 'Kos Melati',
            'kost_address' => 'Jl. Melati 1',
            'status' => PlanOrderStatus::PendingPayment,
        ]);
    }

    public function test_owner_can_create_order_with_price_snapshot(): void
    {
        Mail::fake();

        $channel = $this->platformChannel();

        $this->post('/pesan', $this->orderPayload($channel))->assertRedirect();

        $order = PlanOrder::firstOrFail();

        $this->assertSame(32, strlen($order->code));
        $this->assertSame(450000, $order->amount);
        $this->assertSame('3 bulan', $order->plan_label);
        $this->assertSame('Transfer BRI', $order->method);
        $this->assertSame(PlanOrderStatus::PendingPayment, $order->status);
        $this->assertSame('siti@example.test', $order->email);
        Mail::assertSent(PlanOrderReceivedMail::class);
    }

    public function test_order_rejects_invalid_plan_and_non_platform_channel(): void
    {
        $kost = $this->kost();

        $kostChannel = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'Kanal Kos',
            'is_active' => true,
        ]);

        $this->post('/pesan', $this->orderPayload($kostChannel, ['plan_months' => 5]))
            ->assertSessionHasErrors(['plan_months', 'payment_channel_id']);

        $this->assertDatabaseCount('plan_orders', 0);
    }

    public function test_owner_uploads_and_replaces_proof_after_rejection(): void
    {
        Storage::fake('local');

        $order = $this->pendingOrder();

        $this->post("/pesanan/{$order->code}/bukti", [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $this->assertSame(PlanOrderStatus::Submitted, $order->fresh()->status);
        Storage::disk('local')->assertExists($order->fresh()->proof_path);

        $firstPath = $order->fresh()->proof_path;

        $order->update(['status' => 'rejected', 'reject_reason' => 'Nominal kurang']);

        $this->post("/pesanan/{$order->code}/bukti", [
            'proof' => UploadedFile::fake()->image('bukti-baru.png'),
        ])->assertRedirect();

        $this->assertSame(PlanOrderStatus::Submitted, $order->fresh()->status);
        $this->assertNull($order->fresh()->reject_reason);
        $this->assertNotSame($firstPath, $order->fresh()->proof_path);
        Storage::disk('local')->assertMissing($firstPath);
    }

    public function test_order_status_page_shows_code_plan_and_channel(): void
    {
        $channel = $this->platformChannel(['instructions' => 'Transfer sesuai nominal.']);
        $order = $this->pendingOrder();
        $order->update(['payment_channel_id' => $channel->id, 'method' => $channel->label]);

        $this->get("/pesanan/{$order->code}")
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('3 bulan')
            ->assertSee('Transfer BRI')
            ->assertSee('Transfer sesuai nominal.');
    }

    private function submittedOrder(array $attributes = []): PlanOrder
    {
        $channel = $this->platformChannel();

        $order = $this->pendingOrder();
        $order->update(array_merge([
            'status' => PlanOrderStatus::Submitted,
            'payment_channel_id' => $channel->id,
            'method' => $channel->label,
        ], $attributes));

        return $order->fresh();
    }

    public function test_super_admin_sees_submitted_orders_and_badge(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $order = $this->submittedOrder();

        $this->actingAs($admin)
            ->get('/admin/orders?status=submitted')
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee($order->full_name)
            ->assertSee('Transfer BRI');

        $this->actingAs($admin)
            ->get('/admin/managers')
            ->assertOk()
            ->assertSee('Pesanan')
            ->assertSee('1');
    }

    public function test_admin_can_search_orders_and_keep_the_status_filter_in_pagination(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        foreach (range(1, 21) as $index) {
            PlanOrder::create([
                'code' => 'ORDER-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'plan_months' => 3,
                'plan_label' => '3 bulan',
                'amount' => 450000,
                'full_name' => $index === 21 ? 'Siti Search' : 'Pemesan '.$index,
                'email' => 'owner'.$index.'@example.test',
                'phone' => '08123456789',
                'kost_name' => 'Kos Melati',
                'kost_address' => 'Jl. Melati 1',
                'status' => 'submitted',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'Siti Search', 'status' => 'submitted']))
            ->assertOk()
            ->assertSee('Siti Search')
            ->assertDontSee('Pemesan 1')
            ->assertSee('menu-toolbar', false);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['status' => 'submitted', 'page' => 2]))
            ->assertOk()
            ->assertSee('href="'.e(route('admin.orders.index', ['status' => 'submitted', 'page' => 1])).'"', false)
            ->assertSee('aria-current="page">2</span>', false);
    }

    public function test_manager_cannot_open_order_inbox_or_download_proof(): void
    {
        Storage::fake('local');

        $manager = User::factory()->create(['role' => 'manager']);
        $order = $this->submittedOrder();
        Storage::disk('local')->put('plan-order-proofs/'.$order->id.'/bukti.jpg', 'isi');

        $order->update(['proof_path' => 'plan-order-proofs/'.$order->id.'/bukti.jpg']);

        $this->actingAs($manager)->get('/admin/orders')->assertForbidden();
        $this->actingAs($manager)->get("/admin/orders/{$order->id}/proof")->assertForbidden();
    }

    public function test_approval_creates_kost_and_subscription_without_manager_account(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $order = $this->submittedOrder();

        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/approve")
            ->assertRedirect("/admin/orders/{$order->id}");

        $order->refresh();

        $this->assertSame(PlanOrderStatus::Approved, $order->status);
        $this->assertSame($admin->id, $order->reviewed_by);
        $this->assertNotNull($order->kost_id);
        $this->assertNull($order->user_id);
        $this->assertSame('Kos Melati', $order->kost->name);
        $this->assertSame(0, User::where('email', 'siti@example.test')->count());
        $this->assertDatabaseCount('account_activations', 0);
        $this->assertDatabaseHas('kost_subscriptions', [
            'kost_id' => $order->kost_id,
            'plan_order_id' => $order->id,
            'status' => 'active',
        ]);
        Mail::assertSent(PlanOrderApprovedMail::class);
    }

    public function test_double_approval_is_idempotent_and_does_not_duplicate_kost_or_subscription(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $order = $this->submittedOrder();

        $this->actingAs($admin)->put("/admin/orders/{$order->id}/approve")->assertRedirect();
        $this->actingAs($admin)->put("/admin/orders/{$order->id}/approve")->assertRedirect();

        $this->assertSame(0, User::where('email', 'siti@example.test')->count());
        $this->assertSame(1, Kost::where('name', 'Kos Melati')->count());
        $this->assertSame(1, KostSubscription::where('plan_order_id', $order->id)->count());
        $this->assertSame(0, AccountActivation::count());
        Mail::assertSent(PlanOrderApprovedMail::class, 1);
    }

    public function test_approval_does_not_touch_an_existing_account_with_the_same_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);

        $existing = User::factory()->create([
            'email' => 'siti@example.test',
            'role' => 'resident',
            'password' => 'SandiLama123',
        ]);
        $oldHash = $existing->password;

        $order = $this->submittedOrder();

        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/approve")
            ->assertRedirect("/admin/orders/{$order->id}");

        $this->assertSame($oldHash, $existing->fresh()->password);
        $this->assertSame(UserRole::Resident, $existing->fresh()->role);
        $this->assertSame(PlanOrderStatus::Approved, $order->fresh()->status);
        $this->assertNull($order->fresh()->user_id);
        $this->assertSame(0, $existing->kosts()->count());
    }

    public function test_reject_saves_reason_and_allows_new_proof(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $order = $this->submittedOrder();

        $this->actingAs($admin)->put("/admin/orders/{$order->id}/reject", [
            'reject_reason' => 'Nominal belum sesuai.',
        ])->assertRedirect("/admin/orders/{$order->id}");

        $order->refresh();

        $this->assertSame(PlanOrderStatus::Rejected, $order->status);
        $this->assertSame('Nominal belum sesuai.', $order->reject_reason);
        $this->assertNull($order->user_id);
        Mail::assertSent(PlanOrderRejectedMail::class);
    }

    public function test_second_approval_does_not_resend_the_approval_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $order = $this->submittedOrder();

        $this->actingAs($admin)->put("/admin/orders/{$order->id}/approve")->assertRedirect();
        Mail::assertSent(PlanOrderApprovedMail::class, 1);

        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/approve")
            ->assertRedirect("/admin/orders/{$order->id}")
            ->assertSessionHas('status', 'Pesanan ini sudah disetujui.');

        Mail::assertSent(PlanOrderApprovedMail::class, 1);
        $this->assertDatabaseCount('account_activations', 0);
    }
}
