<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_toggle_is_a_switch_with_sun_and_moon_icons(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('role="switch"', false)
            ->assertSee('aria-checked', false)
            ->assertSee('theme-switch-sun', false)
            ->assertSee('theme-switch-moon', false)
            ->assertSee("localStorage.getItem('theme')", false)
            ->assertSee('prefers-color-scheme');
    }

    public function test_landing_marks_twelve_month_plan_as_best_value(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-plan-featured', false)
            ->assertSeeInOrder(['data-plan-featured', 'Paling hemat'], false);
    }

    public function test_landing_hero_preview_is_marked_decorative(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-hero-preview', false)
            ->assertSeeInOrder(['data-hero-preview', 'aria-hidden="true"'], false)
            ->assertSee('Contoh tampilan');
    }

    public function test_landing_has_anchor_for_each_section(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="kos"', false)
            ->assertSee('id="fitur"', false)
            ->assertSee('id="paket"', false)
            ->assertSee('id="faq"', false)
            ->assertSee('id="kontak"', false);
    }

    public function test_plans_show_monthly_price_savings_and_included_items(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-pricing-mode="total"', false)
            ->assertSee('data-pricing-mode="monthly"', false)
            ->assertSee('data-plan-amount', false)
            ->assertSee('data-plan-sub', false)
            ->assertSee('Rp150.000', false)
            ->assertSee('Rp133.000', false)
            ->assertSee('Rp117.000', false)
            ->assertSee('Hemat Rp100.000')
            ->assertSee('Hemat Rp400.000')
            ->assertSee('Semua paket termasuk')
            ->assertSee('Total');
    }

    public function test_feature_section_is_a_bento_of_five_live_demos(): void
    {
        $response = $this->get('/');
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('Enam pekerjaan, satu layar')
            ->assertSee('data-chart', false)
            ->assertSee('data-chart-range="6"', false)
            ->assertSee('data-chart-range="12"', false)
            ->assertSee('data-chart-detail', false)
            ->assertSee('data-room-chip', false)
            ->assertSee('data-room-detail', false)
            ->assertSee('data-bill-add', false)
            ->assertSee('data-receipt-verify', false)
            ->assertSee('data-import-run', false)
            ->assertSee('Contoh data');

        $this->assertSame(5, substr_count($html, 'data-bento-tile'));
        $this->assertSame(12, substr_count($html, 'data-chart-bar'));
        $this->assertSame(6, substr_count($html, 'data-chart-older'));
    }

    public function test_homepage_shows_owner_contact_services_plans_faq_and_footer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Enam pekerjaan, satu layar')
            ->assertSee('3 bulan')
            ->assertSee('6 bulan')
            ->assertSee('12 bulan')
            ->assertSee('Rp450.000')
            ->assertSee('Rp800.000')
            ->assertSee('Rp1.400.000')
            ->assertSee('Pertanyaan yang sering diajukan')
            ->assertSee('<details', false)
            ->assertSee(config('kelola.owner.email'))
            ->assertSee(config('kelola.owner.name'))
            ->assertSee('href="'.url('/pesan/3').'"', false)
            ->assertSee('<footer', false);
    }
}
