<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomCodeRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManageKostTest extends TestCase
{
    use RefreshDatabase;

    private function manager(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::Manager,
        ], $attributes));
    }

    private function kost(User $manager, array $attributes = []): Kost
    {
        $kost = Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'female',
            'is_public' => true,
        ], $attributes));

        $kost->managers()->attach($manager);

        return $kost;
    }

    public function test_manager_dashboard_lists_each_kost_with_room_summary(): void
    {
        $manager = $this->manager();
        $kostA = $this->kost($manager, ['name' => 'Kos Melati']);
        $kostB = $this->kost($manager, ['name' => 'Kos Anggrek']);

        Room::create([
            'kost_id' => $kostA->id,
            'code' => 'A1',
            'price_monthly' => 750000,
            'status' => 'occupied',
        ]);

        Room::create([
            'kost_id' => $kostA->id,
            'code' => 'A2',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);

        $this->actingAs($manager)
            ->get('/manage')
            ->assertOk()
            ->assertSee('Dasbor pengelola')
            ->assertSee($kostA->name)
            ->assertSee($kostB->name)
            ->assertSee('kamar')
            ->assertSee('terisi')
            ->assertSee('data-dashboard-composition="manager"', false)
            ->assertSee('manager-dashboard-side', false)
            ->assertSee('class="hero-metrics"', false);
    }

    public function test_manager_kost_navigation_uses_the_side_rail_and_keeps_the_kost_context(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}")
            ->assertOk()
            ->assertSee('class="dash-rail"', false)
            ->assertSee(route('manage.kosts.rooms.index', $kost), false)
            ->assertSee('Kamar', false);
    }

    public function test_manager_can_search_rooms_and_filter_by_status(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        foreach (range(1, 21) as $index) {
            Room::create([
                'kost_id' => $kost->id,
                'code' => 'A-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'price_monthly' => 500000,
                'status' => 'available',
            ]);
        }
        Room::create(['kost_id' => $kost->id, 'code' => 'B-02', 'price_monthly' => 600000, 'status' => 'occupied']);

        $this->actingAs($manager)
            ->get(route('manage.kosts.rooms.index', $kost).'?search=A&status=available')
            ->assertOk()
            ->assertSee('A-01')
            ->assertDontSee('B-02')
            ->assertSee('menu-toolbar', false)
            ->assertSee('page=2', false);
    }

    public function test_manager_without_kost_sees_onboarding_and_can_create_first_kost(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->get('/manage')->assertOk()->assertSee('Tambah kos pertama');

        $this->actingAs($manager)->post('/manage/kosts', [
            'name' => 'Kos Melati',
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'female',
            'is_public' => '1',
        ])->assertRedirect();

        $kost = Kost::where('name', 'Kos Melati')->firstOrFail();

        $this->assertSame('female', $kost->gender_policy->value);
        $this->assertDatabaseHas('kost_managers', [
            'kost_id' => $kost->id,
            'user_id' => $manager->id,
        ]);
    }

    public function test_manager_cannot_open_kost_owned_by_another_manager(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostB = $this->kost($managerB);

        $this->actingAs($managerA)
            ->get("/manage/kosts/{$kostB->id}")
            ->assertNotFound();
    }

    public function test_super_admin_has_no_operational_kost_access(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($superAdmin)
            ->get("/manage/kosts/{$kost->id}")
            ->assertForbidden();
    }

    public function test_manager_keeps_room_code_as_typed_and_rejects_duplicate(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/rooms", [
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', [
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
        ]);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/rooms", [
            'code' => 'A1-1',
            'price_monthly' => 800000,
            'status' => 'available',
        ])->assertSessionHasErrors('code');

        $this->assertSame(1, Room::where('kost_id', $kost->id)->count());
    }

    public function test_manager_can_upload_replace_and_serve_room_image(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $first = UploadedFile::fake()->image('room-first.jpg', 1200, 300);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.store', $kost), [
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
            'image' => $first,
        ])->assertRedirect();

        $room = Room::where('kost_id', $kost->id)->firstOrFail();
        Storage::disk('local')->assertExists($room->image_path);

        $oldPath = $room->image_path;
        $second = UploadedFile::fake()->image('room-second.webp', 300, 1200);

        $this->actingAs($manager)->put(route('manage.kosts.rooms.update', [$kost, $room]), [
            'code' => $room->code,
            'price_monthly' => $room->price_monthly,
            'status' => $room->status->value,
            'image' => $second,
        ])->assertRedirect();

        $room->refresh();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($room->image_path);

        $this->get(route('rooms.image', $room))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_manager_can_preview_and_create_grouped_rooms_with_matching_images(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $payload = [
            'groups' => [
                [
                    'code_first' => 'A001',
                    'code_last' => 'A002',
                    'start' => 1,
                    'end' => 2,
                    'padding' => 3,
                    'price_monthly' => 750000,
                    'status' => 'available',
                    'facilities' => "Kipas angin\nLemari",
                ],
            ],
            'images' => [
                UploadedFile::fake()->image('A001.jpg'),
                UploadedFile::fake()->image('A002.jpg'),
            ],
        ];

        $this->actingAs($manager)
            ->get(route('manage.kosts.rooms.bulk-create', $kost))
            ->assertOk()
            ->assertSee('Buat kamar massal');

        $this->actingAs($manager)
            ->post(route('manage.kosts.rooms.bulk-store', $kost), $payload)
            ->assertRedirect(route('manage.kosts.rooms.index', $kost));

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'A001', 'price_monthly' => 750000]);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'A002', 'price_monthly' => 750000]);
        $this->assertDatabaseHas('room_facilities', ['room_id' => Room::where('code', 'A001')->value('id'), 'name' => 'Kipas angin']);
        $this->assertDatabaseHas('room_facilities', ['room_id' => Room::where('code', 'A002')->value('id'), 'name' => 'Lemari']);
        foreach (Room::where('kost_id', $kost->id)->get() as $room) {
            Storage::disk('local')->assertExists($room->image_path);
        }
    }

    public function test_bulk_room_creation_rejects_duplicate_codes_and_unmatched_images_without_partial_writes(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);
        Room::create(['kost_id' => $kost->id, 'code' => 'A001', 'price_monthly' => 500000, 'status' => 'available']);

        $this->actingAs($manager)
            ->post(route('manage.kosts.rooms.bulk-store', $kost), [
                'groups' => [[
                    'code_first' => 'A001', 'code_last' => 'A002',
                    'price_monthly' => 750000, 'status' => 'available', 'facilities' => '',
                ]],
                'images' => [UploadedFile::fake()->image('wrong-name.jpg')],
            ])
            ->assertSessionHasErrors('groups');

        $this->assertSame(1, Room::where('kost_id', $kost->id)->count());
    }

    public function test_bulk_room_creation_allows_rooms_without_images(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.bulk-store', $kost), [
            'groups' => [[
                'code_first' => 'C001',
                'code_last' => 'C002',
                'price_monthly' => 700000,
                'status' => 'available',
                'facilities' => '',
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'C001', 'image_path' => null]);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'C002', 'image_path' => null]);
    }

    public function test_bulk_room_creation_skips_unmatched_images_and_creates_rooms(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.bulk-store', $kost), [
            'groups' => [[
                'code_first' => 'D001',
                'code_last' => 'D002',
                'price_monthly' => 700000,
                'status' => 'available',
                'facilities' => '',
            ]],
            'images' => [UploadedFile::fake()->image('not-a-room.jpg')],
        ])->assertRedirect()->assertSessionHas('warning');

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'D001', 'image_path' => null]);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'D002', 'image_path' => null]);
    }

    public function test_bulk_room_creation_rejects_more_than_three_hundred_rooms(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)
            ->post(route('manage.kosts.rooms.bulk-store', $kost), [
                'groups' => [[
                    'code_first' => 'A001', 'code_last' => 'A301',
                    'price_monthly' => 750000, 'status' => 'available', 'facilities' => '',
                ]],
                'images' => [UploadedFile::fake()->image('A001.jpg')],
            ])
            ->assertSessionHasErrors('groups');

        $this->assertSame(0, Room::where('kost_id', $kost->id)->count());
    }

    public function test_bulk_room_creation_supports_non_prefix_code_patterns(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.bulk-store', $kost), [
            'groups' => [[
                'code_first' => '1A',
                'code_last' => '2A',
                'price_monthly' => 700000,
                'status' => 'available',
                'facilities' => '',
            ]],
            'images' => [UploadedFile::fake()->image('1A.jpg'), UploadedFile::fake()->image('2A.jpg')],
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => '1A']);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => '2A']);
    }

    public function test_bulk_room_creation_supports_letters_before_numeric_suffix(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.bulk-store', $kost), [
            'groups' => [[
                'code_first' => 'BA1', 'code_last' => 'BA2',
                'price_monthly' => 700000, 'status' => 'available', 'facilities' => '',
            ]],
            'images' => [UploadedFile::fake()->image('BA1.jpg'), UploadedFile::fake()->image('BA2.jpg')],
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'BA1']);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'BA2']);
    }

    public function test_bulk_room_creation_rejects_room_code_endpoints_without_one_consistent_number_sequence(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post(route('manage.kosts.rooms.bulk-store', $kost), [
            'groups' => [[
                'code_first' => 'A1X', 'code_last' => 'B2Y',
                'price_monthly' => 700000, 'status' => 'available', 'facilities' => '',
            ]],
        ])->assertSessionHasErrors('groups.0.code_last');

        $this->assertSame(0, Room::where('kost_id', $kost->id)->count());
    }

    public function test_room_code_range_generates_sequence_preserving_numeric_width_and_position(): void
    {
        $this->assertSame(['1A', '2A', '3A'], RoomCodeRange::generate('1A', '3A'));
        $this->assertSame(['BA01', 'BA02', 'BA03'], RoomCodeRange::generate('BA01', 'BA03'));
        $this->assertNull(RoomCodeRange::generate('A1X', 'B2Y'));
    }

    public function test_manager_rejects_invalid_room_image_without_changing_room(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $room = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);

        $this->actingAs($manager)
            ->put(route('manage.kosts.rooms.update', [$kost, $room]), [
                'code' => $room->code,
                'price_monthly' => $room->price_monthly,
                'status' => $room->status->value,
                'image' => UploadedFile::fake()->create('room.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertNull($room->fresh()->image_path);
    }

    public function test_manager_can_remove_existing_room_image_without_replacing_it(): void
    {
        Storage::fake('local');
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $path = 'room-images/'.$kost->id.'/existing.jpg';
        Storage::disk('local')->put($path, 'fake-image');
        $room = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
            'image_path' => $path,
        ]);

        $this->actingAs($manager)->put(route('manage.kosts.rooms.update', [$kost, $room]), [
            'code' => $room->code,
            'price_monthly' => $room->price_monthly,
            'status' => $room->status->value,
            'remove_image' => '1',
        ])->assertRedirect();

        $this->assertNull($room->fresh()->image_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_manager_updates_kost_profile_and_visibility(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->put("/manage/kosts/{$kost->id}", [
            'name' => 'Kos Melati Baru',
            'address' => 'Jl. Baru 2',
            'gender_policy' => 'mixed',
            'is_public' => '0',
            'bank_name' => 'BRI',
            'bank_account_name' => 'Siti',
            'bank_account_number' => '1234567890',
        ])->assertRedirect("/manage/kosts/{$kost->id}");

        $kost->refresh();

        $this->assertSame('Kos Melati Baru', $kost->name);
        $this->assertSame('mixed', $kost->gender_policy->value);
        $this->assertFalse($kost->is_public);
        $this->assertSame('BRI', $kost->bank_name);
    }

    public function test_manager_pages_render(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $room = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);
        $room->facilities()->create(['name' => 'AC']);

        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}")->assertOk()->assertSee('Kos Melati');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/edit")->assertOk()->assertSee('Rekening pembayaran');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/rooms")
            ->assertOk()
            ->assertSee('A1-1')
            ->assertSee('room-mobile-list', false)
            ->assertSee('room-mobile-card', false)
            ->assertSee('Kamar A1-1', false);
        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/rooms/create")
            ->assertOk()
            ->assertSee('Tambah kamar')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/rooms/{$room->id}/edit")->assertOk()->assertSee('AC');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/facilities")->assertOk()->assertSee('Fasilitas umum');
        $this->actingAs($manager)->get("/manage/kosts/{$kost->id}/fields")->assertOk()->assertSee('Form penghuni');
    }
}
