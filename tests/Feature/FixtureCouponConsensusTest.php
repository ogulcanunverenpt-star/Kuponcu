<?php

namespace Tests\Feature;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\CouponItem;
use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\User;
use App\Services\Coupon\FixtureCouponConsensus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FixtureCouponConsensusTest extends TestCase
{
    use RefreshDatabase;

    public function test_picks_are_weighted_by_the_elo_of_the_member_who_made_them(): void
    {
        Cache::flush();
        $fixture = Fixture::factory()->create();
        $strongMember = User::factory()->create();
        $weakMember = User::factory()->create();

        foreach ([3, 2, 1] as $minutesAgo) {
            $this->settleManual($strongMember, PredictionStatus::Won, $minutesAgo);
            $this->settleManual($weakMember, PredictionStatus::Lost, $minutesAgo);
        }

        $this->addPick($strongMember, $fixture, 'Ev sahibi');
        $this->addPick($weakMember, $fixture, 'Deplasman');

        $consensus = app(FixtureCouponConsensus::class)->forFixture($fixture);

        $this->assertSame(2, $consensus['coupon_count']);
        $this->assertSame(['Ev sahibi', 'Deplasman'], array_column($consensus['outcomes'], 'label'));
        $this->assertGreaterThan($consensus['outcomes'][1]['percentage'], $consensus['outcomes'][0]['percentage']);
        $this->assertEqualsWithDelta(100.0, array_sum(array_column($consensus['outcomes'], 'percentage')), 0.2);
    }

    public function test_only_approved_manual_coupons_count_towards_the_consensus(): void
    {
        Cache::flush();
        $fixture = Fixture::factory()->create();
        $member = User::factory()->create();

        $this->addPick($member, $fixture, 'Beraberlik', CouponStatus::Pending);

        $consensus = app(FixtureCouponConsensus::class)->forFixture($fixture);

        $this->assertSame(0, $consensus['coupon_count']);
        $this->assertSame([], $consensus['outcomes']);
    }

    private function settleManual(User $user, PredictionStatus $result, int $minutesAgo): void
    {
        Coupon::factory()->create([
            'user_id' => $user->id,
            'type' => CouponType::Manual,
            'status' => CouponStatus::Approved,
            'result' => $result,
            'settled_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    private function addPick(User $user, Fixture $fixture, string $selection, CouponStatus $status = CouponStatus::Approved): void
    {
        $coupon = Coupon::factory()->create([
            'user_id' => $user->id,
            'type' => CouponType::Manual,
            'status' => $status,
            'approved_at' => $status === CouponStatus::Approved ? now() : null,
        ]);

        CouponItem::create([
            'coupon_id' => $coupon->id,
            'prediction_id' => Prediction::factory()->create(['fixture_id' => $fixture->id])->id,
            'position' => 1,
            'match_label' => 'Test maçı',
            'selection' => $selection,
            'status' => PredictionStatus::Pending,
        ]);
    }
}
