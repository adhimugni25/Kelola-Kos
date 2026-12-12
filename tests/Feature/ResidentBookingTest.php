<?php

namespace Tests\Feature;

use App\Enums\LeaseStatus;
use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\PaymentChannel;
use App\Models\Resident;
use App\Models\ResidentFieldValue;
use App\Models\Room;
use App\Models\ServiceSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentBookingTest extends TestCase
{
    use RefreshDatabase;

    private function residentUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::Resident,
        ], $attributes));
    }

    private function kost(array $attributes = []): Kost
    {
        return Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ], $attributes));
    }

    private function room(Kost $kost, array $attributes = []): Room
    {
        return Room::create(array_merge([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ], $attributes));
    }

    private function channel(Kost $kost, array $attributes = []): PaymentChannel
    {
        return PaymentChannel::create(array_merge([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'BRI',
            'provider' => 'BRI',
            'account_name' => 'Pemilik Kos',
            'account_number' => '1234567890',
            'instructions' => 'Transfer sesuai nominal tagihan.',
            'is_active' => true,
            'sort_order' => 1,
        ], $attributes));
    }

    private function identity(User $resident, Kost $kost, array $overrides = [])
    {
        $roomId = $overrides['room_id']
            ?? $kost->rooms()->where('status', 'available')->value('id')
            ?? $this->room($kost)->id;

        return $this->actingAs($resident)->post("/resident/book/{$kost->id}/identity", array_merge([
            'full_name' => $resident->name,
            'phone' => '08123456789',
            'email' => $resident->email,
            'room_id' => $roomId,
        ], $overrides));
    }

    public function test_booking_creates_resident_lease_and_subscription(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost(['name' => 'Kos Tanpa Isian']);
        $room = $this->room($kost);
        $channel = $this->channel($kost);
        $service = $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}?room={$room->id}")->assertOk();

        $this->identity($resident, $kost)->assertRedirect("/resident/book/{$kost->id}/services");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", [
            'services' => [$service->id],
        ])->assertRedirect("/resident/book/{$kost->id}/period");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 3,
            'pay_mode' => 'monthly',
        ])->assertRedirect("/resident/book/{$kost->id}/review");

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/review")
            ->assertOk()
            ->assertSee('A1-1')
            ->assertSee('WiFi');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ])->assertRedirect("/resident/book/{$kost->id}/confirm");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm")
            ->assertRedirectContains('/resident/invoices/');

        $profile = Resident::where('kost_id', $kost->id)->where('user_id', $resident->id)->firstOrFail();
        $lease = $profile->leases()->firstOrFail();

        $this->assertSame(LeaseStatus::Pending, $lease->status);
        $this->assertSame(3, $lease->duration_months);
        $this->assertSame('monthly', $lease->pay_mode->value);
        $this->assertSame('booked', $room->fresh()->status->value);

        $subscription = $profile->subscriptions()->firstOrFail();

        $this->assertSame($service->id, $subscription->personal_service_id);
        $this->assertSame(now()->startOfMonth()->toDateString(), $subscription->start_month->toDateString());
    }

    public function test_payment_step_groups_active_channels_and_rejects_channels_from_another_kost(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $channel = $this->channel($kost);
        $otherChannel = $this->channel($this->kost(['name' => 'Kos Lain']), ['label' => 'BNI']);

        $this->identity($resident, $kost);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'monthly',
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/payment")
            ->assertOk()
            ->assertSee('Transfer bank')
            ->assertSee('BRI')
            ->assertSee('images/payment/bri.svg', false)
            ->assertSee('1234567890')
            ->assertSee('Pemilik Kos');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $otherChannel->id,
        ])->assertSessionHasErrors('payment_channel_id');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ])->assertRedirect("/resident/book/{$kost->id}/confirm");
    }

    public function test_review_does_not_create_booking_until_payment_is_selected(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $this->channel($kost);

        $this->identity($resident, $kost);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'monthly',
        ]);

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm")
            ->assertRedirect("/resident/book/{$kost->id}/payment");

        $this->assertSame(0, Lease::count());
    }

    public function test_required_custom_text_field_blocks_booking(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost(['name' => 'Kos Wajib NIK']);
        $field = $kost->fieldDefinitions()->create([
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
            'is_required' => true,
        ]);

        $this->identity($resident, $kost)->assertSessionHasErrors('fields.'.$field->id);
        $this->assertSame(0, Resident::count());
    }

    public function test_required_file_field_is_saved_to_private_disk_and_only_owner_can_open_it(): void
    {
        Storage::fake('local');

        $resident = $this->residentUser();
        $other = $this->residentUser(['email' => 'lain@example.test']);
        $kost = $this->kost(['name' => 'Kos Wajib KTP']);
        $room = $this->room($kost);
        $channel = $this->channel($kost);
        $field = $kost->fieldDefinitions()->create([
            'key' => 'ktp_photo',
            'label' => 'Foto KTP',
            'type' => 'file',
            'is_required' => true,
        ]);

        $this->identity($resident, $kost)->assertSessionHasErrors('fields.'.$field->id);

        $this->identity($resident, $kost, [
            'fields' => [
                $field->id => UploadedFile::fake()->image('ktp.jpg'),
            ],
        ])->assertRedirect("/resident/book/{$kost->id}/services");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'upfront',
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm")->assertRedirectContains('/resident/invoices/');

        $value = ResidentFieldValue::query()
            ->whereHas('resident', fn ($query) => $query
                ->where('kost_id', $kost->id)
                ->where('user_id', $resident->id))
            ->where('field_definition_id', $field->id)
            ->firstOrFail();

        Storage::disk('local')->assertExists($value->value);

        $this->actingAs($resident)->get("/resident/documents/{$value->id}")->assertOk();
        $this->actingAs($other)->get("/resident/documents/{$value->id}")->assertNotFound();
    }

    public function test_room_must_still_be_available_and_cannot_be_booked_twice(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $channel = $this->channel($kost);

        $this->identity($resident, $kost);
        $this->actingAs($resident)->get("/resident/book/{$kost->id}?room=999999")
            ->assertRedirect(route('public.kosts.show', $kost).'#rooms');
        $this->identity($resident, $kost);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'monthly',
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm")->assertRedirectContains('/resident/invoices/');

        $second = $this->residentUser(['email' => 'kedua@example.test']);
        $this->actingAs($second)->get("/resident/book/{$kost->id}?room={$room->id}")
            ->assertRedirect(route('public.kosts.show', $kost).'#rooms');
    }

    public function test_identity_without_room_returns_to_public_room_list(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();

        $this->actingAs($resident)
            ->get("/resident/book/{$kost->id}")
            ->assertRedirect(route('public.kosts.show', $kost).'#rooms')
            ->assertSessionHas('warning', 'Pilih kamar dulu sebelum mengisi formulir.');
    }

    public function test_identity_uses_query_room_and_shows_selected_room_summary(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost, ['code' => 'A1-1', 'name' => 'Kamar depan']);

        $this->actingAs($resident)
            ->get(route('resident.book.identity', ['kost' => $kost, 'room' => $room->id]))
            ->assertOk()
            ->assertSee('Kamar depan')
            ->assertSee('A1-1')
            ->assertSee('Rp750.000')
            ->assertSee('name="room_id"', false)
            ->assertSee('Ganti kamar')
            ->assertSee('booking-selected-room', false)
            ->assertSeeInOrder(['Identitas', 'Layanan', 'Durasi', 'Tinjau', 'Bayar'])
            ->assertDontSee('step-label">Kamar', false);
    }

    public function test_identity_rejects_unavailable_foreign_and_malformed_rooms(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $occupied = $this->room($kost, ['status' => 'occupied']);
        $foreign = $this->room($this->kost(['name' => 'Kos Lain']));

        foreach (["room={$occupied->id}", "room={$foreign->id}", "room[]={$occupied->id}"] as $query) {
            $this->actingAs($resident)
                ->get("/resident/book/{$kost->id}?{$query}")
                ->assertRedirect(route('public.kosts.show', $kost).'#rooms')
                ->assertSessionHas('warning', 'Kamar yang dipilih sudah tidak tersedia.');
        }
    }

    public function test_changing_room_clears_later_choices(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $oldRoom = $this->room($kost, ['code' => 'A1-1']);
        $newRoom = $this->room($kost, ['code' => 'A1-2']);

        $this->actingAs($resident)
            ->withSession(['booking' => [
                'kost_id' => $kost->id,
                'room_id' => $oldRoom->id,
                'service_ids' => [1],
                'duration_months' => 3,
                'pay_mode' => 'upfront',
                'payment_channel_id' => 1,
            ]])
            ->get("/resident/book/{$kost->id}?room={$newRoom->id}")
            ->assertOk();

        $draft = session('booking');
        $this->assertSame($newRoom->id, $draft['room_id']);
        $this->assertArrayNotHasKey('service_ids', $draft);
        $this->assertArrayNotHasKey('duration_months', $draft);
        $this->assertArrayNotHasKey('pay_mode', $draft);
        $this->assertArrayNotHasKey('payment_channel_id', $draft);
    }

    public function test_confirmation_page_renders_with_selected_room(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost, ['code' => 'A1-9']);
        $channel = $this->channel($kost);

        $this->actingAs($resident)->withSession(['booking' => [
            'kost_id' => $kost->id,
            'room_id' => $room->id,
            'identity' => [
                'full_name' => $resident->name,
                'phone' => '08123456789',
                'email' => $resident->email,
                'fields' => [],
            ],
            'service_ids' => [],
            'duration_months' => 1,
            'pay_mode' => 'monthly',
            'payment_channel_id' => $channel->id,
        ]])->get("/resident/book/{$kost->id}/confirm")
            ->assertOk()
            ->assertSee('A1-9');
    }

    public function test_legacy_room_page_redirects_to_public_room_list(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();

        $this->actingAs($resident)
            ->get("/resident/book/{$kost->id}/room")
            ->assertRedirect(route('public.kosts.show', $kost).'#rooms');
    }

    public function test_resident_dashboard_links_to_public_room_list(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();

        Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $resident->id,
            'full_name' => $resident->name,
            'phone' => '08123456789',
            'email' => $resident->email,
        ]);

        $this->actingAs($resident)
            ->get('/resident')
            ->assertOk()
            ->assertSee(route('public.kosts.show', $kost).'#rooms', false);
    }

    public function test_hidden_kost_cannot_be_booked(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost(['is_public' => false]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}")->assertNotFound();
    }

    public function test_resident_starts_and_stops_subscription_next_month(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $profile = Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $resident->id,
            'full_name' => $resident->name,
            'phone' => '08123',
            'email' => $resident->email,
        ]);
        Lease::create([
            'kost_id' => $kost->id,
            'room_id' => $room->id,
            'resident_id' => $profile->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonths(2),
            'duration_months' => 2,
            'pay_mode' => 'monthly',
            'status' => 'active',
        ]);

        $current = $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);
        $next = $kost->personalServices()->create([
            'name' => 'Laundry',
            'price_monthly' => 30000,
            'is_active' => true,
        ]);

        $subscription = ServiceSubscription::create([
            'kost_id' => $kost->id,
            'resident_id' => $profile->id,
            'personal_service_id' => $current->id,
            'start_month' => now()->startOfMonth(),
        ]);

        $this->actingAs($resident)
            ->put("/resident/subscriptions/{$subscription->id}/stop")
            ->assertRedirect();

        $this->assertSame(
            now()->startOfMonth()->addMonth()->toDateString(),
            $subscription->fresh()->end_month->toDateString(),
        );

        $this->actingAs($resident)->post('/resident/subscriptions', [
            'personal_service_id' => $next->id,
        ])->assertRedirect();

        $nextSubscription = ServiceSubscription::query()
            ->where('resident_id', $profile->id)
            ->where('personal_service_id', $next->id)
            ->firstOrFail();

        $this->assertSame(
            now()->startOfMonth()->addMonth()->toDateString(),
            $nextSubscription->start_month->toDateString(),
        );
    }

    public function test_resident_cannot_stop_someone_elses_subscription(): void
    {
        $owner = $this->residentUser();
        $other = $this->residentUser(['email' => 'lain@example.test']);
        $kost = $this->kost();
        $profile = Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $owner->id,
            'full_name' => $owner->name,
            'phone' => '08123',
            'email' => $owner->email,
        ]);
        $service = $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);
        $subscription = ServiceSubscription::create([
            'kost_id' => $kost->id,
            'resident_id' => $profile->id,
            'personal_service_id' => $service->id,
            'start_month' => now()->startOfMonth(),
        ]);

        $this->actingAs($other)
            ->put("/resident/subscriptions/{$subscription->id}/stop")
            ->assertNotFound();

        $this->assertNull($subscription->fresh()->end_month);
    }

    public function test_activating_lease_occupies_room_and_ending_frees_it(): void
    {
        $kost = $this->kost();
        $room = $this->room($kost, ['status' => 'booked']);
        $profile = Resident::create([
            'kost_id' => $kost->id,
            'full_name' => 'Budi',
            'phone' => '08123',
            'email' => 'budi@example.test',
        ]);
        $lease = Lease::create([
            'kost_id' => $kost->id,
            'room_id' => $room->id,
            'resident_id' => $profile->id,
            'start_date' => now(),
            'end_date' => now()->addMonth(),
            'duration_months' => 1,
            'pay_mode' => 'monthly',
            'status' => 'pending',
        ]);

        $lease->activate();

        $this->assertSame(LeaseStatus::Active, $lease->fresh()->status);
        $this->assertSame('occupied', $room->fresh()->status->value);

        $lease->end();

        $this->assertSame(LeaseStatus::Ended, $lease->fresh()->status);
        $this->assertSame('available', $room->fresh()->status->value);
    }

    public function test_booking_step_pages_and_dashboard_render(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $service = $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);
        $kost->fieldDefinitions()->create([
            'key' => 'nik',
            'label' => 'NIK',
            'type' => 'text',
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}?room={$room->id}")
            ->assertOk()
            ->assertSee('Formulir Pemesanan Kamar')
            ->assertSee('booking-crumbs', false)
            ->assertSee('NIK');

        $this->identity($resident, $kost, ['fields' => [$kost->fieldDefinitions()->first()->id => '3171000000000001']]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/services")
            ->assertOk()
            ->assertSee('WiFi')
            ->assertSee('Formulir Pemesanan Kamar')
            ->assertSee('Estimasi rincian biaya')
            ->assertSee('Total per bulan');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", ['services' => [$service->id]]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/period")
            ->assertOk()
            ->assertSee('Durasi dan cara bayar')
            ->assertSee('Tanggal selesai estimasi')
            ->assertSee('Rp800.000');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 2,
            'pay_mode' => 'upfront',
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/review")
            ->assertOk()->assertSee('Tinjau pesanan')->assertSee('WiFi');

        $this->channel($kost);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $kost->paymentChannels()->first()->id,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm");

        $this->actingAs($resident)->get('/resident')
            ->assertOk()
            ->assertSee('Kos Melati')
            ->assertSee('A1-1')
            ->assertSee('WiFi')
            ->assertSee('resident-dashboard-summary', false)
            ->assertSee('resident-dashboard-invoices', false)
            ->assertSee('resident-dashboard-leases', false)
            ->assertSee('resident-mobile-nav', false)
            ->assertSee('theme-switch-compact', false)
            ->assertSee('theme-switch-flip', false)
            ->assertSee('theme-switch-face theme-switch-face-sun', false)
            ->assertSee('theme-switch-face theme-switch-face-moon', false)
            ->assertSee('theme-switch-icon-desktop theme-switch-sun', false)
            ->assertSee('theme-switch-icon-desktop theme-switch-moon', false);
    }
}
