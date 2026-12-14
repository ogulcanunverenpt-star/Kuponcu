<?php

namespace Tests\Feature;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\CouponItem;
use App\Models\Prediction;
use App\Models\User;
use App\Services\Coupon\CouponLeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CouponLeaderboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private function settleManual(User $user, PredictionStatus $result, int $minutesAgo = 0): void
    {
        Coupon::factory()->create([
            'user_id' => $user->id,
            'type' => CouponType::Manual,
            'status' => CouponStatus::Approved,
            'result' => $result,
            'settled_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    public function test_members_with_more_wins_rank_above_members_with_losses(): void
    {
        $winner = User::factory()->create(['name' => 'Kazanan']);
        $loser = User::factory()->create(['name' => 'Kaybeden']);

        foreach ([3, 2, 1] as $minutesAgo) {
            $this->settleManual($winner, PredictionStatus::Won, $minutesAgo);
            $this->settleManual($loser, PredictionStatus::Lost, $minutesAgo);
        }

        $board = app(CouponLeaderboardService::class)->leaderboard();

        $this->assertSame(['Kazanan', 'Kaybeden'], $board->pluck('name')->all());
        $this->assertGreaterThan(CouponLeaderboardService::START_RATING, $board[0]['elo']);
        $this->assertLessThan(CouponLeaderboardService::START_RATING, $board[1]['elo']);
    }

    public function test_members_need_the_minimum_number_of_settled_coupons_to_be_ranked(): void
    {
        $member = User::factory()->create();
        $this->settleManual($member, PredictionStatus::Won);
        $this->settleManual($member, PredictionStatus::Won);

        $this->assertTrue(app(CouponLeaderboardService::class)->leaderboard()->isEmpty());
    }

    public function test_voided_coupons_do_not_count_towards_the_ranking(): void
    {
        $member = User::factory()->create();
        $this->settleManual($member, PredictionStatus::Won);
        $this->settleManual($member, PredictionStatus::Won);
        $this->settleManual($member, PredictionStatus::Void);
        $this->settleManual($member, PredictionStatus::Void);

        $this->assertTrue(app(CouponLeaderboardService::class)->leaderboard()->isEmpty());
    }

    public function test_ai_coupon_of_the_day_is_the_approved_coupon_with_the_highest_combined_probability(): void
    {
        $this->createAiCoupon([80, 80]);
        $strongest = $this->createAiCoupon([90, 85]);

        $pick = app(CouponLeaderboardService::class)->aiCouponOfTheDay();

        $this->assertSame($strongest->id, $pick['coupon']->id);
        $this->assertEqualsWithDelta(76.5, $pick['probability'], 0.01);
    }

    public function test_home_page_renders_ranked_members_when_data_exists(): void
    {
        $this->seed();
        Cache::flush();
        $winner = User::factory()->create(['name' => 'Ranklı Üye']);
        foreach ([3, 2, 1] as $minutesAgo) {
            $this->settleManual($winner, PredictionStatus::Won, $minutesAgo);
        }

        $this->get(route('home'))->assertOk()->assertSee('Ranklı Üye');
    }

    private function createAiCoupon(array $probabilities): Coupon
    {
        $coupon = Coupon::factory()->ai()->create(['approved_at' => now()]);

        foreach ($probabilities as $position => $probability) {
            $prediction = Prediction::factory()->create(['probability' => $probability]);
            CouponItem::create([
                'coupon_id' => $coupon->id,
                'prediction_id' => $prediction->id,
                'position' => $position + 1,
                'match_label' => 'Test maçı',
                'selection' => 'Ev sahibi',
                'status' => PredictionStatus::Pending,
            ]);
        }

        return $coupon;
    }
}
