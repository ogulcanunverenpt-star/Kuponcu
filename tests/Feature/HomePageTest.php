<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_the_hero_and_market_sections(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Tahmin masası')
            ->assertSee('Kupon')
            ->assertSee('Tüm tahminler')
            ->assertSee('Örnek veri');
    }

    public function test_public_information_pages_are_available(): void
    {
        $this->seed();

        $this->get('/how-it-works')->assertOk()->assertSee('Dixon–Coles');
        $this->get('/responsible-gambling')->assertOk()->assertSee('18+');
        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Nigeria Data Protection Act 2023')
            ->assertSee(config('betly.support_email'));
        $this->get('/support')
            ->assertOk()
            ->assertSee('Burada olmamızın amacı')
            ->assertSee(config('betly.support_email'));
        $this->get('/terms')
            ->assertOk()
            ->assertSee('Kullanım Koşulları')
            ->assertSee('Kuponcu bir bahis şirketi değildir.')
            ->assertSee(config('betly.support_email'));
    }
}
