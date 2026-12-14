<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_keeps_a_single_review_that_they_can_update(): void
    {
        $this->seed();
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 3, 'body' => 'Fena degil'])->assertRedirect();
        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 5, 'body' => 'Cok iyi'])->assertRedirect();

        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', ['user_id' => $member->id, 'rating' => 5, 'body' => 'Cok iyi']);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $this->seed();
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 0])->assertSessionHasErrors('rating');
        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 6])->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_home_page_lists_the_latest_reviews(): void
    {
        $this->seed();
        Review::factory()->create(['body' => 'Ana sayfa yorumu']);

        $this->get(route('home'))->assertOk()->assertSee('Ana sayfa yorumu');
    }
}
