<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    public function test_switching_to_a_supported_locale_stores_it_in_the_session(): void
    {
        $this->get('/language/en')
            ->assertRedirect()
            ->assertSessionHas('locale', 'en');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->get('/language/xx')->assertNotFound();
    }

    public function test_turkish_locale_is_applied_to_rendered_pages(): void
    {
        $this->withSession(['locale' => 'tr'])
            ->get('/login')
            ->assertOk()
            ->assertSee('Giriş yap');
    }
}
