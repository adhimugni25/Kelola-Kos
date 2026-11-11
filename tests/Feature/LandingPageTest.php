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
}
