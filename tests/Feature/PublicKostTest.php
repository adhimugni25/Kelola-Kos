<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicKostTest extends TestCase
{
    use RefreshDatabase;

    private function kost(array $attributes = []): Kost
    {
        return Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati',
            'address' => 'Jl. Melati 1',
            'description' => 'Kos nyaman dekat kampus.',
            'gender_policy' => 'female',
            'is_public' => true,
        ], $attributes));
    }

    public function test_homepage_lists_only_public_kosts_with_price_range(): void
    {
        $public = $this->kost();
        Room::create(['kost_id' => $public->id, 'code' => 'A1', 'price_monthly' => 700000, 'status' => 'available']);
        Room::create(['kost_id' => $public->id, 'code' => 'A2', 'price_monthly' => 900000, 'status' => 'occupied']);

        $this->kost([
            'name' => 'Kos Tersembunyi',
            'slug' => 'kos-tersembunyi',
            'is_public' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kos Melati')
            ->assertSee('Khusus Putri')
            ->assertSee('Rp700.000')
            ->assertSee('Rp900.000')
            ->assertDontSee('Kos Tersembunyi');
    }

    public function test_public_kost_detail_shows_available_rooms_and_facilities(): void
    {
        $kost = $this->kost();

        $available = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
            'description' => 'Kamar sudut',
        ]);
        $available->facilities()->create(['name' => 'AC']);
        $available->facilities()->create(['name' => 'Lemari']);

        Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-2',
            'price_monthly' => 800000,
            'status' => 'occupied',
        ]);

        $kost->sharedFacilities()->create(['name' => 'Musala', 'note' => 'Gratis']);
        $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->get('/kos/kos-melati')
            ->assertOk()
            ->assertSee('Kos Melati')
            ->assertSee('Khusus Putri')
            ->assertSee('Musala')
            ->assertSee('WiFi')
            ->assertSee('Rp50.000')
            ->assertSee('A1-1')
            ->assertSee('AC')
            ->assertSee('Lemari')
            ->assertSee('kost-room-details', false)
            ->assertSee('kost-room-action', false)
            ->assertSee('Fasilitas kamar', false)
            ->assertDontSee('A1-2');
    }

    public function test_public_kost_detail_exposes_professional_booking_layout(): void
    {
        $kost = $this->kost([
            'description' => str_repeat('Kos nyaman dengan lingkungan yang tenang dan akses mudah ke fasilitas umum. ', 3),
        ]);
        $room = Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);
        $room->facilities()->create(['name' => 'AC']);
        $kost->sharedFacilities()->create(['name' => 'Musala']);
        $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ]);

        $this->get(route('public.kosts.show', $kost))
            ->assertOk()
            ->assertSee('class="kost-detail-hero"', false)
            ->assertSee('class="glass kost-booking-panel"', false)
            ->assertSee('class="kost-room-grid"', false)
            ->assertSee('class="room-image-frame kost-room-image-frame is-plate"', false)
            ->assertSee('class="kost-room-plate"', false)
            ->assertSee('class="kost-facilities-grid"', false)
            ->assertSee('data-description-toggle', false)
            ->assertSee('Ketersediaan dan biaya ditampilkan sebelum konfirmasi.')
            ->assertSee('id="rooms"', false)
            ->assertSee('kost-services-section', false)
            ->assertSee(route('register'), false)
            ->assertSee(route('login'), false);
    }

    public function test_public_kost_detail_hides_sections_without_data_and_shows_summary_facts(): void
    {
        $kost = $this->kost();
        Room::create([
            'kost_id' => $kost->id,
            'code' => 'B1',
            'price_monthly' => 500000,
            'status' => 'available',
        ]);

        $this->get(route('public.kosts.show', $kost))
            ->assertOk()
            ->assertSee('<strong>1</strong> kamar tersedia', false)
            ->assertSee('<strong>Rp500.000</strong>/bulan', false)
            ->assertDontSee('id="facilities"', false)
            ->assertDontSee('id="services"', false)
            ->assertDontSee('class="kost-section-nav"', false);
    }

    public function test_hidden_kost_detail_is_not_found_by_url(): void
    {
        $this->kost([
            'name' => 'Kos Tersembunyi',
            'slug' => 'kos-tersembunyi',
            'is_public' => false,
        ]);

        $this->get('/kos/kos-tersembunyi')->assertNotFound();
    }

    public function test_unknown_kost_slug_is_not_found(): void
    {
        $this->get('/kos/tidak-ada')->assertNotFound();
    }

    public function test_inactive_personal_service_is_not_shown(): void
    {
        $kost = $this->kost();

        $kost->personalServices()->create([
            'name' => 'WiFi Lama',
            'price_monthly' => 40000,
            'is_active' => false,
        ]);

        $this->get('/kos/kos-melati')
            ->assertOk()
            ->assertDontSee('WiFi Lama');
    }

    public function test_layout_has_theme_toggle_and_saved_preference(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-theme-toggle')
            ->assertSee("localStorage.getItem('theme')", false)
            ->assertSee('prefers-color-scheme');
    }
}
