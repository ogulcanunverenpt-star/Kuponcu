<?php

namespace App\Services\Coupon;

use App\Enums\CouponType;
use App\Models\CouponItem;
use App\Models\Fixture;
use Illuminate\Support\Collection;

/**
 * Member picks for one fixture, weighted by each member's Elo.
 *
 * A pick's share is the Elo sum of the members who chose it, divided by the Elo
 * sum of all member picks on the fixture. Only approved manual coupons count.
 */
final class FixtureCouponConsensus
{
    public function __construct(private readonly CouponLeaderboardService $leaderboard) {}

    /**
     * @return array{coupon_count: int, outcomes: list<array{label: string, percentage: float, coupon_count: int}>}
     */
    public function forFixture(Fixture $fixture): array
    {
        $items = CouponItem::query()
            ->whereHas('prediction', fn ($query) => $query->where('fixture_id', $fixture->id))
            ->whereHas('coupon', fn ($query) => $query->approved()
                ->where('type', CouponType::Manual->value)
                ->whereNotNull('user_id'))
            ->with('coupon:id,user_id')
            ->get(['id', 'coupon_id', 'selection']);

        if ($items->isEmpty()) {
            return ['coupon_count' => 0, 'outcomes' => []];
        }

        $elo = $this->leaderboard->eloByUser();

        $groups = $items->groupBy(fn (CouponItem $item): string => mb_strtolower(trim($item->selection)))
            ->map(fn (Collection $group): array => [
                'label' => (string) $group->first()->selection,
                'coupon_count' => $group->pluck('coupon_id')->unique()->count(),
                'weight' => $group->sum(fn (CouponItem $item): float => $elo[$item->coupon->user_id] ?? CouponLeaderboardService::START_RATING),
            ]);

        $totalWeight = $groups->sum('weight');

        $outcomes = $groups
            ->map(fn (array $group): array => [
                'label' => $group['label'],
                'percentage' => round($group['weight'] / $totalWeight * 100, 1),
                'coupon_count' => $group['coupon_count'],
            ])
            ->sortByDesc('percentage')
            ->values()
            ->all();

        return [
            'coupon_count' => $items->pluck('coupon_id')->unique()->count(),
            'outcomes' => $outcomes,
        ];
    }
}
