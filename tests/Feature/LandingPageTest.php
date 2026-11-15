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

    public function test_plans_are_selectable_with_a_single_default_selection(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('data-plan-options', false)
            ->assertSee('role="radiogroup"', false)
            ->assertSee('aria-label="Pilih paket langganan"', false)
            ->assertSeeInOrder(['data-plan-months="3"', 'data-plan-option', 'role="radio"', 'aria-checked="true"', 'tabindex="0"'], false)
            ->assertSeeInOrder(['data-plan-months="6"', 'data-plan-option', 'role="radio"', 'aria-checked="false"', 'tabindex="-1"'], false)
            ->assertSeeInOrder(['data-plan-months="12"', 'data-plan-option', 'role="radio"', 'aria-checked="false"', 'tabindex="-1"'], false)
            ->assertSee('Paket dipilih', false)
            ->assertSee('Lanjutkan dengan paket 3 bulan', false)
            ->assertSee('Pesan 6 bulan', false)
            ->assertSee('Pesan 12 bulan', false)
            ->assertSee('href="'.url('/pesan/3').'"', false)
            ->assertSee('href="'.url('/pesan/6').'"', false)
            ->assertSee('href="'.url('/pesan/12').'"', false);

        preg_match_all('/<button[^>]*data-plan-option[^>]*role="radio"[^>]*>(.*?)<\/button>/s', $response->getContent(), $radioMatches);

        $this->assertCount(3, $radioMatches[0]);

        foreach ($radioMatches[1] as $radioContent) {
            $this->assertDoesNotMatchRegularExpression('/<a\b/', $radioContent);
        }

        preg_match('/<article(?=[^>]*data-plan-months="12")(?=[^>]*data-plan-featured="true")[^>]*>(.*?)<\/article>/s', $response->getContent(), $featuredMatch);

        $this->assertSame(1, preg_match('/data-plan-recommendation/', $featuredMatch[1] ?? ''));
        $this->assertSame(1, preg_match('/aria-checked="false"/', $featuredMatch[1] ?? ''));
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

    public function test_landing_sections_use_reduced_motion_aware_scroll_reveal(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-scroll-reveal', false)
            ->assertSee('data-scroll-reveal', false);
    }

    public function test_scroll_reveal_uses_more_noticeable_transition_values(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('opacity: 0.45;', $css);
        $this->assertStringContainsString('translateY(32px) scale(0.98)', $css);
        $this->assertStringContainsString('opacity 700ms ease', $css);
        $this->assertStringContainsString('translateY(0) scale(1)', $css);
    }

    public function test_section_typography_is_consistent_outside_the_hero(): void
    {
        $response = $this->get('/')->assertOk();
        $html = $response->getContent();

        preg_match('/<section class="relative"[^>]*>(.*?)<\/section>/s', $html, $heroMatch);
        $this->assertNotEmpty($heroMatch[1] ?? null);
        $this->assertStringNotContainsString('text-2xl font-semibold tracking-tight sm:text-3xl', $heroMatch[1]);

        $response
            ->assertSee('text-3xl font-semibold tracking-tight sm:text-4xl', false)
            ->assertSee('max-w-[40rem] text-base leading-relaxed text-[var(--text-muted)]', false);
    }

    public function test_plans_show_total_price_monthly_equivalent_savings_and_included_items(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-pricing-mode', false)
            ->assertDontSee('data-plan-period', false)
            ->assertSee('data-plan-price', false)
            ->assertSee('≈ Rp150.000/bulan', false)
            ->assertSee('Rp150.000', false)
            ->assertSee('Rp133.000', false)
            ->assertSee('Rp117.000', false)
            ->assertSee('Hemat Rp100.000')
            ->assertSee('Hemat Rp400.000')
            ->assertSee('Semua paket termasuk')
            ->assertSee('Paket langganan');
    }

    public function test_plan_cta_remains_clickable_above_the_card_selection_overlay(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('.plan-card > :not(.plan-select):not(.plan-cta)', $css);
    }

    public function test_feature_section_shows_partner_map_and_honest_empty_state(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Lokasi mitra kos')
            ->assertSee('data-partner-map', false)
            ->assertSee('Belum ada lokasi mitra yang ditampilkan.')
            ->assertDontSee('data-bento-tile', false)
            ->assertDontSee('data-chart-range', false)
            ->assertDontSee('data-room-chip', false);
    }

    public function test_homepage_shows_owner_contact_services_plans_faq_and_footer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Lokasi mitra kos')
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
