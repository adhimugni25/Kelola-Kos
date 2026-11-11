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

    public function test_homepage_shows_owner_contact_services_plans_faq_and_footer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Jasa untuk pemilik kos')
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
