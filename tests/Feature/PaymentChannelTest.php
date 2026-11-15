<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_channels_are_scoped_to_kost_or_platform(): void
    {
        $global = PaymentChannel::create([
            'kost_id' => null,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'account_name' => 'Pemilik Sistem',
            'account_number' => '0000000000',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $kost = Kost::create([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati',
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        $local = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'qris',
            'label' => 'QRIS Kos Melati',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $this->assertNull($global->kost);
        $this->assertTrue($local->kost->is($kost));
        $this->assertSame(2, PaymentChannel::query()->active()->count());
        $this->assertSame(1, PaymentChannel::query()->forPlatform()->count());
        $this->assertSame(1, $kost->paymentChannels()->count());
        $this->assertSame('Transfer Bank', $global->type->label());
    }

    public function test_qris_is_returned_as_private_data_uri(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-qris/1/qr.png', 'fake-image-bytes');

        $channel = PaymentChannel::create([
            'kost_id' => null,
            'type' => 'qris',
            'label' => 'QRIS',
            'qr_path' => 'payment-qris/1/qr.png',
            'is_active' => true,
        ]);

        $this->assertStringStartsWith('data:', $channel->qrDataUri());
        $this->get('/storage/payment-qris/1/qr.png')->assertForbidden();
    }

    public function test_super_admin_creates_global_channel(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->post('/admin/channels', [
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'provider' => 'BRI',
            'account_name' => 'Pemilik Sistem',
            'account_number' => '0000000000',
            'instructions' => 'Transfer sesuai nominal, lalu unggah bukti.',
            'is_active' => '1',
            'sort_order' => 1,
        ])->assertRedirect('/admin/channels');

        $this->assertDatabaseHas('payment_channels', [
            'kost_id' => null,
            'label' => 'Transfer BRI',
            'is_active' => true,
        ]);
    }

    public function test_manager_cannot_open_global_channel_admin(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($manager)->get('/admin/channels')->assertForbidden();
    }

    private function kostWithManager(User $manager, string $name = 'Kos Melati'): Kost
    {
        $kost = Kost::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        $kost->managers()->attach($manager);

        return $kost;
    }

    public function test_manager_creates_channel_for_own_kost(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/channels", [
            'type' => 'ewallet',
            'label' => 'DANA Kos Melati',
            'provider' => 'DANA',
            'account_name' => 'Siti',
            'account_number' => '08123456789',
            'is_active' => '1',
            'sort_order' => 1,
        ])->assertRedirect("/manage/kosts/{$kost->id}/channels");

        $this->assertDatabaseHas('payment_channels', [
            'kost_id' => $kost->id,
            'label' => 'DANA Kos Melati',
        ]);
    }

    public function test_manager_cannot_touch_channel_of_another_kost(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kostA = $this->kostWithManager($manager, 'Kos A');
        $kostB = $this->kostWithManager(User::factory()->create(['role' => 'manager']), 'Kos B');

        $channelB = PaymentChannel::create([
            'kost_id' => $kostB->id,
            'type' => 'bank_transfer',
            'label' => 'Kanal B',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kostA->id}/channels/{$channelB->id}", [
                'type' => 'bank_transfer',
                'label' => 'Diubah',
            ])
            ->assertNotFound();

        $this->assertSame('Kanal B', $channelB->fresh()->label);
    }

    public function test_manager_catalog_lists_system_providers_with_logos(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/channels")
            ->assertOk()
            ->assertSee('BCA')
            ->assertSee('BJB')
            ->assertSee('ShopeePay')
            ->assertSee('QRIS')
            ->assertSee('images/payment/bca.svg', false)
            ->assertSee('Simpan metode pembayaran');
    }

    public function test_manager_activates_catalog_provider_with_account_details(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/channels/catalog", [
                'channels' => [
                    'bca' => [
                        'is_active' => '1',
                        'account_number' => '1234567890',
                        'account_name' => 'Siti Pemilik',
                    ],
                    'bri' => [
                        'is_active' => '0',
                    ],
                ],
            ])
            ->assertRedirect("/manage/kosts/{$kost->id}/channels");

        $this->assertDatabaseHas('payment_channels', [
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'provider' => 'BCA',
            'label' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Siti Pemilik',
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('payment_channels', [
            'kost_id' => $kost->id,
            'provider' => 'BRI',
        ]);
    }

    public function test_catalog_requires_account_details_when_provider_is_active(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/channels/catalog", [
                'channels' => [
                    'bca' => ['is_active' => '1'],
                ],
            ])
            ->assertSessionHasErrors(['channels.bca.account_number', 'channels.bca.account_name']);
    }

    public function test_catalog_requires_qris_image_when_activated(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/channels/catalog", [
                'channels' => [
                    'qris' => ['is_active' => '1'],
                ],
            ])
            ->assertSessionHasErrors('channels.qris.qr');
    }

    public function test_catalog_does_not_touch_channels_of_another_kost(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $kost = $this->kostWithManager($manager, 'Kos A');
        $other = $this->kostWithManager(User::factory()->create(['role' => 'manager']), 'Kos B');

        $otherChannel = PaymentChannel::create([
            'kost_id' => $other->id,
            'type' => 'bank_transfer',
            'provider' => 'BCA',
            'label' => 'BCA',
            'account_number' => '999',
            'account_name' => 'Pemilik Lain',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/channels/catalog", [
                'channels' => [
                    'bca' => [
                        'is_active' => '1',
                        'account_number' => '123',
                        'account_name' => 'Siti',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('999', $otherChannel->fresh()->account_number);
        $this->assertSame('Pemilik Lain', $otherChannel->fresh()->account_name);
    }

    /**
     * @return array{0: Kost, 1: Invoice, 2: User}
     */
    private function invoiceForResident(): array
    {
        $kost = Kost::create([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
            'bank_name' => 'BRI',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Siti Pemilik',
        ]);

        $user = User::factory()->create(['role' => 'resident']);
        $resident = Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'phone' => '08123456789',
            'email' => $user->email,
        ]);

        $invoice = Invoice::create([
            'kost_id' => $kost->id,
            'resident_id' => $resident->id,
            'period' => now()->format('Y-m'),
            'status' => 'unpaid',
            'due_date' => now()->addDays(7),
        ]);

        $invoice->items()->create([
            'kind' => 'room',
            'description' => 'Kamar A1',
            'amount' => 750000,
        ]);

        return [$kost, $invoice, $user];
    }

    public function test_resident_only_sees_active_channels_of_own_kost(): void
    {
        [$kost, $invoice, $residentUser] = $this->invoiceForResident();

        PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'ewallet',
            'label' => 'Kanal Nonaktif',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $otherKost = Kost::create([
            'name' => 'Kos Lain',
            'slug' => 'kos-lain-'.uniqid(),
            'address' => 'Jl. Lain 2',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        PaymentChannel::create([
            'kost_id' => $otherKost->id,
            'type' => 'qris',
            'label' => 'Kanal Kos Lain',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($residentUser)
            ->get("/resident/invoices/{$invoice->id}")
            ->assertOk()
            ->assertSee('Transfer BRI')
            ->assertDontSee('Kanal Nonaktif')
            ->assertDontSee('Kanal Kos Lain');
    }

    public function test_resident_payment_uses_channel_snapshot(): void
    {
        Storage::fake('local');
        [$kost, $invoice, $residentUser] = $this->invoiceForResident();

        $channel = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'is_active' => true,
        ]);

        $this->actingAs($residentUser)->post("/resident/invoices/{$invoice->id}/payments", [
            'payment_channel_id' => (string) $channel->id,
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $payment = Payment::firstOrFail();
        $this->assertSame($channel->id, $payment->payment_channel_id);
        $this->assertSame('Transfer BRI', $payment->method);
    }

    public function test_resident_cannot_use_channel_from_another_kost(): void
    {
        Storage::fake('local');
        [, $invoice, $residentUser] = $this->invoiceForResident();

        $otherKost = Kost::create([
            'name' => 'Kos Lain',
            'slug' => 'kos-lain-'.uniqid(),
            'address' => 'Jl. Lain 2',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        $otherChannel = PaymentChannel::create([
            'kost_id' => $otherKost->id,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'is_active' => true,
        ]);

        $this->actingAs($residentUser)->post("/resident/invoices/{$invoice->id}/payments", [
            'payment_channel_id' => (string) $otherChannel->id,
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('payment_channel_id');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_keeps_label_after_channel_deactivated(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        [$kost, $invoice, $residentUser] = $this->invoiceForResident();
        $kost->managers()->attach($manager);

        $channel = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'Transfer BRI',
            'is_active' => true,
        ]);

        $payment = $invoice->payments()->create([
            'kost_id' => $kost->id,
            'resident_id' => $invoice->resident_id,
            'payment_channel_id' => $channel->id,
            'method' => 'Transfer BRI',
            'proof_path' => 'payment-proofs/'.$kost->id.'/bukti.jpg',
            'status' => 'submitted',
        ]);

        $channel->update(['is_active' => false]);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('Transfer BRI');
    }
}
