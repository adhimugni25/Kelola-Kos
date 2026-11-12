<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\PaymentChannel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
}
