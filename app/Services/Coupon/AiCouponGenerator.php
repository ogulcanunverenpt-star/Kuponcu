<?php

namespace App\Services\Coupon;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\Prediction;
use App\Models\PredictionHistory;
use Illuminate\Support\Collection;

/**
 * Builds AI coupons only from market/outcome pairs whose real settled history
 * is large enough and well calibrated. Pairs without that evidence are never
 * used, so the coupon is empty rather than guessed when data is thin.
 */
final class AiCouponGenerator
{
    /**
     * @return array{coupon: ?Coupon, reason: string}
     */
    public function generate(): array
    {
        $calibrated = $this->calibratedOutcomes();

        if ($calibrated->isEmpty()) {
            return [
                'coupon' => null,
                'reason' => 'No market/outcome has enough settled real predictions yet (need at least '
                    .config('coupons.ai.min_sample').' settled picks with a calibrated hit rate).',
            ];
        }

        $minProbability = (float) config('coupons.ai.min_probability');

        $legs = Prediction::query()
            ->whereHas('fixture', fn ($query) => $query->openForPredictions())
            ->with(['fixture.homeTeam', 'fixture.awayTeam', 'market'])
            ->get()
            ->filter(fn (Prediction $prediction): bool => (float) $prediction->probability >= $minProbability)
            ->map(fn (Prediction $prediction): ?array => $this->leg($prediction, $calibrated))
            ->filter()
            ->groupBy(fn (array $leg): int => $leg['prediction']->fixture_id)
            ->map(fn (Collection $fixtureLegs): array => $fixtureLegs->sortByDesc('hit_rate')->first())
            ->sortByDesc('hit_rate')
            ->take((int) config('coupons.ai.max_legs'))
            ->values();

        if ($legs->count() < (int) config('coupons.ai.min_legs')) {
            return [
                'coupon' => null,
                'reason' => 'Only '.$legs->count().' calibrated pick(s) across different matches are available; at least '
                    .config('coupons.ai.min_legs').' are required.',
            ];
        }

        $coupon = Coupon::create([
            'type' => CouponType::Ai,
            'status' => CouponStatus::Approved,
            'title' => 'AI coupon '.now()->format('d M Y H:i'),
            'approved_at' => now(),
        ]);

        $legs->each(function (array $leg, int $index) use ($coupon): void {
            /** @var Prediction $prediction */
            $prediction = $leg['prediction'];

            $coupon->items()->create([
                'prediction_id' => $prediction->id,
                'position' => $index + 1,
                'match_label' => $prediction->fixture->homeTeam?->name.' vs '.$prediction->fixture->awayTeam?->name,
                'selection' => $prediction->outcome_label,
                'status' => PredictionStatus::Pending,
            ]);
        });

        return ['coupon' => $coupon->load('items'), 'reason' => ''];
    }

    /**
     * Hit rate (0-100) per market/outcome that passes all calibration gates.
     *
     * @return Collection<string, float>
     */
    private function calibratedOutcomes(): Collection
    {
        $minSample = (int) config('coupons.ai.min_sample');
        $minHitRate = (float) config('coupons.ai.min_hit_rate');
        $maxGap = (float) config('coupons.ai.max_calibration_gap');

        return PredictionHistory::query()
            ->whereIn('status', [PredictionStatus::Won->value, PredictionStatus::Lost->value])
            ->selectRaw(
                'market_name, outcome_label, COUNT(*) as sample, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as wins, AVG(probability) as avg_probability',
                [PredictionStatus::Won->value],
            )
            ->groupBy('market_name', 'outcome_label')
            ->get()
            ->mapWithKeys(function ($row) use ($minSample, $minHitRate, $maxGap): array {
                $sample = (int) $row->sample;
                $hitRate = $sample > 0 ? ((int) $row->wins) / $sample * 100 : 0.0;
                $gap = abs($hitRate - (float) $row->avg_probability);

                if ($sample < $minSample || $hitRate < $minHitRate || $gap > $maxGap) {
                    return [];
                }

                return [$this->key($row->market_name, $row->outcome_label) => round($hitRate, 2)];
            });
    }

    /**
     * @param  Collection<string, float>  $calibrated
     * @return ?array{prediction: Prediction, hit_rate: float}
     */
    private function leg(Prediction $prediction, Collection $calibrated): ?array
    {
        $hitRate = $calibrated->get($this->key($prediction->market?->name, $prediction->outcome_label));

        return $hitRate === null ? null : ['prediction' => $prediction, 'hit_rate' => (float) $hitRate];
    }

    private function key(?string $marketName, ?string $outcomeLabel): string
    {
        return $marketName.'|'.$outcomeLabel;
    }
}
