<?php

namespace App\Services\Coupon;

use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\CouponItem;
use App\Models\LineupPrediction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Ranks members by how their settled manual coupons performed.
 *
 * Each won or lost manual coupon is one Elo game against a fixed 1500 baseline,
 * processed in settlement order. Voided coupons are ignored. The leaderboard lists
 * members with at least MIN_SETTLED settled coupons so one lucky ticket does not
 * dominate the ranking.
 */
final class CouponLeaderboardService
{
    public const START_RATING = 1500.0;

    public const K_FACTOR = 32.0;

    public const MIN_SETTLED = 3;

    public const ELO_CACHE_KEY = 'coupon:elo-by-user';

    /**
     * @return Collection<int, array{user_id: int, name: string, elo: int, won: int, lost: int, rate: float}>
     */
    public function leaderboard(int $limit = 5): Collection
    {
        $stats = $this->ratings();

        $lineupBonuses = LineupPrediction::query()
            ->whereNotNull('settled_at')
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(elo_delta) as total')
            ->pluck('total', 'user_id');

        foreach ($stats as $userId => $row) {
            $stats[$userId]['elo'] += (float) ($lineupBonuses[$userId] ?? 0);
        }

        $names = User::query()
            ->whereIn('id', array_keys($stats))
            ->pluck('name', 'id');

        return collect($stats)
            ->filter(fn (array $row): bool => $row['won'] + $row['lost'] >= self::MIN_SETTLED)
            ->sortByDesc(fn (array $row): array => [
                $row['elo'],
                $row['won'] / ($row['won'] + $row['lost']),
            ])
            ->take($limit)
            ->map(fn (array $row, int $userId): array => [
                'user_id' => $userId,
                'name' => (string) ($names->get($userId) ?? __('Member')),
                'elo' => (int) round($row['elo']),
                'won' => $row['won'],
                'lost' => $row['lost'],
                'rate' => round($row['won'] / ($row['won'] + $row['lost']) * 100, 1),
            ])
            ->values();
    }

    /**
     * Current Elo per member: manual coupon ratings plus first-11 lineup bonuses.
     * Cached as a plain array, because the cache store cannot serialize models.
     *
     * @return array<int, float>
     */
    public function eloByUser(): array
    {
        return Cache::remember(self::ELO_CACHE_KEY, now()->addMinutes(5), function (): array {
            $lineupBonuses = LineupPrediction::query()
                ->whereNotNull('settled_at')
                ->groupBy('user_id')
                ->selectRaw('user_id, SUM(elo_delta) as total')
                ->pluck('total', 'user_id');

            $elo = [];

            foreach ($this->ratings() as $userId => $row) {
                $elo[$userId] = $row['elo'] + (float) ($lineupBonuses[$userId] ?? 0);
            }

            return $elo;
        });
    }

    /**
     * @return Collection<int, Coupon>
     */
    public function topWonCoupons(int $limit = 5): Collection
    {
        return Coupon::query()
            ->approved()
            ->where('type', CouponType::Manual->value)
            ->where('result', PredictionStatus::Won->value)
            ->with(['user:id,name', 'items'])
            ->orderByDesc('total_odds')
            ->orderByDesc('settled_at')
            ->limit($limit)
            ->get();
    }

    /**
     * The approved AI coupon created today with the highest combined probability.
     *
     * @return array{coupon: Coupon, probability: float}|null
     */
    public function aiCouponOfTheDay(): ?array
    {
        $coupons = Coupon::query()
            ->approved()
            ->where('type', CouponType::Ai->value)
            ->whereDate('approved_at', today())
            ->with('items.prediction')
            ->get();

        return $coupons
            ->map(fn (Coupon $coupon): array => [
                'coupon' => $coupon,
                'probability' => $this->combinedProbability($coupon),
            ])
            ->filter(fn (array $entry): bool => $entry['probability'] > 0)
            ->sortByDesc('probability')
            ->first();
    }

    /**
     * @return array<int, array{elo: float, won: int, lost: int}>
     */
    private function ratings(): array
    {
        $ratings = [];

        $coupons = Coupon::query()
            ->approved()
            ->where('type', CouponType::Manual->value)
            ->whereNotNull('user_id')
            ->whereIn('result', [PredictionStatus::Won->value, PredictionStatus::Lost->value])
            ->orderBy('settled_at')
            ->orderBy('id')
            ->get(['id', 'user_id', 'result']);

        foreach ($coupons as $coupon) {
            $row = $ratings[$coupon->user_id] ?? ['elo' => self::START_RATING, 'won' => 0, 'lost' => 0];
            $won = $coupon->result === PredictionStatus::Won;

            $expected = 1 / (1 + 10 ** ((self::START_RATING - $row['elo']) / 400));
            $row['elo'] += self::K_FACTOR * (($won ? 1 : 0) - $expected);

            if ($won) {
                $row['won']++;
            } else {
                $row['lost']++;
            }

            $ratings[$coupon->user_id] = $row;
        }

        return $ratings;
    }

    /**
     * Product of leg probabilities on the 0-100 scale, as a percentage.
     */
    private function combinedProbability(Coupon $coupon): float
    {
        $legs = $coupon->items
            ->map(fn (CouponItem $item): ?float => $item->prediction?->probability !== null ? (float) $item->prediction->probability / 100 : null);

        if ($legs->isEmpty() || $legs->contains(null)) {
            return 0.0;
        }

        return round($legs->reduce(fn (float $carry, float $leg): float => $carry * $leg, 1.0) * 100, 2);
    }
}
