<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_renders_the_moving_indicator(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('class="nav-indicator"', false)
            ->assertSee('data-nav-indicator', false)
            ->assertSee('data-nav', false);
    }

    public function test_guest_menu_uses_text_links_and_marks_the_current_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('class="nav-link is-active" aria-current="page">Masuk', false)
            ->assertDontSee('class="btn btn-primary" style="min-height:36px;padding:6px 14px;">Daftar', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('class="nav-link is-active" aria-current="page">Daftar', false);
    }

    public function test_resident_menu_marks_the_current_page_as_active(): void
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);

        $this->actingAs($resident)
            ->get('/resident')
            ->assertOk()
            ->assertSee('class="nav-link is-active" aria-current="page">Dasbor', false);

        $this->actingAs($resident)
            ->get('/resident/invoices')
            ->assertOk()
            ->assertSee('class="nav-link is-active" aria-current="page">Tagihan', false);
    }

    public function test_resident_invoices_page_uses_shared_menu_shell_and_table_wrapper(): void
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);

        $this->actingAs($resident)
            ->get(route('resident.invoices.index'))
            ->assertOk()
            ->assertSee('data-menu-shell', false)
            ->assertSee('class="glass table-wrap"', false)
            ->assertSee('Belum ada tagihan', false);
    }

    public function test_resident_navbar_contains_logout_control(): void
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);

        $response = $this->actingAs($resident)->get('/resident');

        $response
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('>Keluar</button>', false);
    }

    public function test_super_admin_rail_marks_orders_as_active(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('dash-rail-link is-active', false)
            ->assertSee(route('admin.orders.index', ['status' => 'submitted']), false);
    }

    public function test_admin_dashboard_renders_feature_navigation_in_the_side_rail(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($admin)->get('/admin');

        $response
            ->assertOk()
            ->assertSee('class="dash-rail"', false)
            ->assertSee(route('admin.orders.index'), false)
            ->assertSee('Pesanan', false);
    }

    public function test_admin_feature_navigation_is_not_duplicated_in_the_topbar(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($admin)->get('/admin');

        $topbar = str($response->getContent())->before('</nav>')->toString();

        $this->assertStringNotContainsString('Pesanan', $topbar);
        $this->assertStringNotContainsString('Akun pengelola', $topbar);
        $this->assertStringNotContainsString('Kanal pembayaran', $topbar);
    }

    public function test_menu_components_expose_consistent_structure_on_admin_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('data-menu-shell', false)
            ->assertSee('class="menu-heading-content"', false)
            ->assertSee('class="menu-toolbar-search menu-search"', false)
            ->assertSee('class="menu-toolbar-filters menu-filters"', false)
            ->assertSee('class="menu-toolbar-actions"', false);
    }

    public function test_admin_navbar_contains_password_theme_and_logout_controls_once(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($admin)->get('/admin');

        $response
            ->assertOk()
            ->assertSee('class="nav-account"', false)
            ->assertSee('Password', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('Ubah Sandi', false)
            ->assertSee('data-theme-toggle', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-theme-toggle'));
    }

    public function test_manager_navbar_contains_password_theme_and_logout_controls_once(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($manager)->get('/manage');

        $response
            ->assertOk()
            ->assertSee('class="nav-account"', false)
            ->assertSee('Password', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('Ubah Sandi', false)
            ->assertSee('data-theme-toggle', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-theme-toggle'));
    }

    public function test_dashboard_and_kost_detail_render_only_one_manager_rail(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = Kost::create([
            'name' => 'Kos Test',
            'slug' => 'kos-test-'.uniqid(),
            'address' => 'Jl. Test 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
        $kost->managers()->attach($manager);

        foreach ([route('manage.dashboard'), route('manage.kosts.show', $kost)] as $url) {
            $response = $this->actingAs($manager)->followingRedirects()->get($url)->assertOk();

            $this->assertSame(1, substr_count($response->getContent(), 'data-dashboard-rail'));
        }
    }

    public function test_admin_rail_renders_named_menu_labels_and_drawer_hooks(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($admin)->get('/admin');

        $response
            ->assertOk()
            ->assertSee('>Ringkasan</span>', false)
            ->assertSee('>Pesanan</span>', false)
            ->assertSee('>Kos dan langganan</span>', false)
            ->assertSee('>Akun pengelola</span>', false)
            ->assertSee('>Kanal pembayaran</span>', false)
            ->assertSee('data-rail-toggle', false)
            ->assertSee('data-rail-backdrop', false);
    }

    public function test_manager_rail_renders_named_menu_labels_for_portfolio_and_kost(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = Kost::create([
            'name' => 'Kos Label Test',
            'slug' => 'kos-label-test-'.uniqid(),
            'address' => 'Jl. Label 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
        $kost->managers()->attach($manager);

        $secondKost = Kost::create([
            'name' => 'Kos Kedua Test',
            'slug' => 'kos-kedua-test-'.uniqid(),
            'address' => 'Jl. Label 2',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
        $secondKost->managers()->attach($manager);

        $portfolio = $this->actingAs($manager)->get('/manage');

        $portfolio
            ->assertOk()
            ->assertSee('>Dasbor</span>', false)
            ->assertSee('>Kos Label Test</span>', false)
            ->assertSee('>Kos Kedua Test</span>', false)
            ->assertSee('data-rail-toggle', false)
            ->assertSee('data-rail-backdrop', false);

        $detail = $this->actingAs($manager)->followingRedirects()->get(route('manage.kosts.show', $kost));

        $detail
            ->assertOk()
            ->assertSee('>Ringkasan</span>', false)
            ->assertSee('>Kamar</span>', false)
            ->assertSee('>Fasilitas</span>', false)
            ->assertSee('>Form penghuni</span>', false)
            ->assertSee('>Pembayaran</span>', false)
            ->assertSee('>Kanal bayar</span>', false)
            ->assertSee('>Scan QR</span>', false)
            ->assertSee('>Impor</span>', false)
            ->assertSee('>Laporan</span>', false)
            ->assertSee('>Data kos</span>', false);
    }

    public function test_manager_mobile_navigation_has_accessible_drawer_hooks_and_kost_destinations(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = Kost::create([
            'name' => 'Kos Mobile Test',
            'slug' => 'kos-mobile-test-'.uniqid(),
            'address' => 'Jl. Mobile 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
        $kost->managers()->attach($manager);

        $this->actingAs($manager)
            ->get(route('manage.kosts.rooms.index', $kost))
            ->assertOk()
            ->assertSee('data-rail-toggle', false)
            ->assertSee('aria-controls="dashboard-rail"', false)
            ->assertSee('data-rail-backdrop', false)
            ->assertSee(route('manage.kosts.rooms.index', $kost), false)
            ->assertSee('data-dashboard-rail', false);
    }
}
