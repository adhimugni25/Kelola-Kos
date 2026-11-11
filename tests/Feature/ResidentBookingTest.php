<?php

namespace Tests\Feature;

use App\Enums\LeaseStatus;
use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\PersonalService;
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

    private function identity(User $resident, Kost $kost, array $overrides = [])
    {
        return $this->actingAs($resident)->post("/resident/book/{$kost->id}/identity", array_merge([
            'full_name' => $resident->name,
            'phone' => '08123456789',
            'email' => $resident->email,
        ], $overrides));
    }

    public function test_booking_creates_resident_lease_and_subscription(): void
    {
        $resident = $this->residentUser();
        $kost = $this->kost(['name' => 'Kos Tanpa Isian']);
        $room = $this->room($kost);
        $service = $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}")->assertOk();

        $this->identity($resident, $kost)->assertRedirect("/resident/book/{$kost->id}/room");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", [
            'room_id' => $room->id,
        ])->assertRedirect("/resident/book/{$kost->id}/services");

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
        ])->assertRedirect("/resident/book/{$kost->id}/room");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'upfront',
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

        $this->identity($resident, $kost);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => 999999])
            ->assertSessionHasErrors('room_id');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", []);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'monthly',
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm")->assertRedirectContains('/resident/invoices/');

        $second = $this->residentUser(['email' => 'kedua@example.test']);
        $this->identity($second, $kost);
        $this->actingAs($second)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id])
            ->assertSessionHasErrors('room_id');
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

        $this->actingAs($resident)->get("/resident/book/{$kost->id}")
            ->assertOk()->assertSee('Pesan kamar')->assertSee('NIK');

        $this->identity($resident, $kost, ['fields' => [$kost->fieldDefinitions()->first()->id => '3171000000000001']]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/room")
            ->assertOk()->assertSee('A1-1');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/services")
            ->assertOk()->assertSee('WiFi');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", ['services' => [$service->id]]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/period")
            ->assertOk()->assertSee('Durasi dan cara bayar');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 2,
            'pay_mode' => 'upfront',
        ]);

        $this->actingAs($resident)->get("/resident/book/{$kost->id}/review")
            ->assertOk()->assertSee('Tinjau pesanan')->assertSee('WiFi');

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm");

        $this->actingAs($resident)->get('/resident')
            ->assertOk()
            ->assertSee('Kos Melati')
            ->assertSee('A1-1')
            ->assertSee('WiFi');
    }
}
