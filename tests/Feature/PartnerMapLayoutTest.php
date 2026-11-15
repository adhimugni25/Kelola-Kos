<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerMapLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_card_uses_more_of_the_page_width_and_keeps_its_content_compact(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Lokasi mitra kos')
            ->assertSee('max-w-none', false)
            ->assertSee('px-3', false)
            ->assertSee('sm:px-4', false)
            ->assertSee('lg:px-5', false)
            ->assertSee('aspect-[940/360]', false)
            ->assertSee('viewBox="30 30 940 360"', false)
            ->assertSee('mt-6 rounded-2xl', false)
            ->assertSee('p-1 sm:p-2', false)
            ->assertDontSee('Geometri:', false)
            ->assertSee('id="paket"', false)
            ->assertSee('id="faq"', false);
    }
}
