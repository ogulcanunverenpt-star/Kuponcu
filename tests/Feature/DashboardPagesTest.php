<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_filters_and_watchlist_pages_render_for_members(): void
    {
        $this->seed();
        $user = User::factory()->create(['email_verified_at' => now()]);
        $fixture = Fixture::factory()->create(['kickoff_at' => now()->addDay()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sıradaki izleme listesi')
            ->assertSee('Bildirimler');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Bildirimler')
            ->assertSee('Tüm bildirim türleri');

        $this->actingAs($user)
            ->get(route('notifications.index', ['status' => 'unread']))
            ->assertOk()
            ->assertSee('Okunmamış');

        $this->actingAs($user)
            ->get(route('saved-filters.index'))
            ->assertOk()
            ->assertSee('Bir filtre seti kaydet')
            ->assertSee('Filtre setlerin');

        $this->actingAs($user)
            ->post(route('saved-filters.store'), [
                'name' => 'High confidence',
                'filters' => ['confidence' => 'high', 'date' => 'weekend'],
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('saved-filters.index'))
            ->assertOk()
            ->assertSee('Yüksek güven');

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('İzlenen maçlar');

        $this->actingAs($user)
            ->post(route('watchlist.toggle', $fixture))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee($fixture->homeTeam->name)
            ->assertSee('Kaldır');
    }

    public function test_profile_settings_page_shows_each_account_section_once(): void
    {
        $this->seed();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk();

        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'Sorumlu oyun</h2>'));
        $this->assertSame(1, substr_count($html, 'İki faktörlü kimlik doğrulama</h2>'));
    }
}
