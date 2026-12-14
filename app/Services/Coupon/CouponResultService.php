<?php

namespace App\Services\Coupon;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\CouponItem;
use App\Models\PredictionResult;
use Illuminate\Support\Facades\Cache;

final class CouponResultService
{
    /**
     * Copies settled prediction outcomes into approved AI coupons. Only
     * coupons that are still pending are touched, so settled results never change.
     */
    public function syncAiCoupons(): int
    {
        $coupons = Coupon::query()
            ->where('type', CouponType::Ai->value)
            ->where('status', CouponStatus::Approved->value)
            ->where('result', PredictionStatus::Pending->value)
            ->with('items')
            ->get();

        foreach ($coupons as $coupon) {
            $this->syncCoupon($coupon);
        }

        return $coupons->count();
    }

    /**
     * Won and lost counts plus rate (0-100) for approved coupons, grouped by type.
     *
     * @return array<string, array{won: int, lost: int, rate: ?float}>
     */
    public function successRates(): array
    {
        $rates = [];

        foreach (CouponType::cases() as $type) {
            $base = Coupon::query()->approved()->where('type', $type->value);
            $won = (clone $base)->where('result', PredictionStatus::Won->value)->count();
            $lost = (clone $base)->where('result', PredictionStatus::Lost->value)->count();
            $settled = $won + $lost;

            $rates[$type->value] = [
                'won' => $won,
                'lost' => $lost,
                'rate' => $settled > 0 ? round($won / $settled * 100, 1) : null,
            ];
        }

        return $rates;
    }

    /**
     * Sets the result of each selection in a manual coupon, then derives the coupon
     * result from them. The coupon stays pending until every selection is settled.
     *
     * @param  array<int, string>  $statuses  Coupon item id => won, lost or void.
     */
    public function settleManualItems(Coupon $coupon, array $statuses): void
    {
        $coupon->items->each(function (CouponItem $item) use ($statuses): void {
            if (isset($statuses[$item->id])) {
                $item->update(['status' => PredictionStatus::from($statuses[$item->id])]);
            }
        });

        $coupon->load('items');
        $result = $this->couponResult($coupon);

        $coupon->update([
            'result' => $result,
            'settled_at' => $result->isSettled() ? now() : null,
        ]);

        Cache::forget(CouponLeaderboardService::ELO_CACHE_KEY);
    }

    private function syncCoupon(Coupon $coupon): void
    {
        $outcomes = PredictionResult::query()
            ->whereIn('prediction_id', $coupon->items->pluck('prediction_id')->filter())
            ->pluck('status', 'prediction_id');

        $coupon->items->each(function (CouponItem $item) use ($outcomes): void {
            $status = $item->prediction_id !== null ? $outcomes->get($item->prediction_id) : null;

            if ($status instanceof PredictionStatus && $status->isSettled() && $item->status !== $status) {
                $item->update(['status' => $status]);
            }
        });

        $result = $this->couponResult($coupon);

        if ($result !== PredictionStatus::Pending) {
            $coupon->update(['result' => $result, 'settled_at' => now()]);
        }
    }

    private function couponResult(Coupon $coupon): PredictionStatus
    {
        $statuses = $coupon->items->map(fn (CouponItem $item): PredictionStatus => $item->status ?? PredictionStatus::Pending);

        if ($statuses->contains(PredictionStatus::Lost)) {
            return PredictionStatus::Lost;
        }

        if ($statuses->isEmpty() || ! $statuses->every(fn (PredictionStatus $status): bool => $status->isSettled())) {
            return PredictionStatus::Pending;
        }

        // A void leg is removed from the bet, so the coupon only voids when every leg is void.
        return $statuses->every(fn (PredictionStatus $status): bool => $status === PredictionStatus::Void)
            ? PredictionStatus::Void
            : PredictionStatus::Won;
    }
}
