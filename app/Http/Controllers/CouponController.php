<?php

namespace App\Http\Controllers;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Http\Requests\StoreManualCouponRequest;
use App\Models\Coupon;
use App\Models\Prediction;
use App\Services\Coupon\CouponResultService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request, CouponResultService $results): View
    {
        $type = $request->query('type') === CouponType::Manual->value ? CouponType::Manual : CouponType::Ai;

        $results->syncAiCoupons();

        return view('coupons.index', [
            'type' => $type,
            'coupons' => Coupon::query()
                ->approved()
                ->where('type', $type->value)
                ->with('items')
                ->latest('approved_at')
                ->paginate(12)
                ->withQueryString(),
            'rates' => $results->successRates(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('coupons.create', [
            'myCoupons' => Coupon::query()
                ->where('user_id', $request->user()->id)
                ->where('type', CouponType::Manual->value)
                ->with('items')
                ->latest()
                ->limit(10)
                ->get(),
            'predictionsByFixture' => $this->openPredictionsByFixture(),
            'minOdds' => config('coupons.manual.min_odds'),
            'maxOdds' => config('coupons.manual.max_odds'),
            'maxLegs' => config('coupons.manual.max_legs'),
        ]);
    }

    public function store(StoreManualCouponRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $coupon = Coupon::create([
            'user_id' => $request->user()->id,
            'type' => CouponType::Manual,
            'title' => $data['title'] ?? null,
            'status' => CouponStatus::Pending,
            'total_odds' => $data['total_odds'],
            'stake' => $data['stake'] ?? null,
        ]);

        $predictions = Prediction::query()
            ->with('fixture.homeTeam', 'fixture.awayTeam')
            ->whereIn('id', collect($data['items'])->pluck('prediction_id'))
            ->get()
            ->keyBy('id');

        foreach (array_values($data['items']) as $index => $item) {
            $prediction = $predictions[(int) $item['prediction_id']];

            $coupon->items()->create([
                'position' => $index + 1,
                'prediction_id' => $prediction->id,
                'match_label' => $prediction->fixture->fixtureLabel(),
                'selection' => $prediction->outcome_label,
            ]);
        }

        return redirect()->route('coupons.create')
            ->with('success', __('Coupon submitted. It will be published after admin approval.'));
    }

    /**
     * Lets the coupon owner or an admin set the result of each selection.
     */
    public function reportResult(Request $request, Coupon $coupon, CouponResultService $results): RedirectResponse
    {
        $user = $request->user();

        abort_unless($coupon->user_id === $user->id || $user->isAdmin(), 403);

        if ($coupon->type !== CouponType::Manual || $coupon->status !== CouponStatus::Approved) {
            return back()->with('error', __('Results can only be reported for approved manual coupons.'));
        }

        $data = $request->validate([
            'results' => ['required', 'array'],
            'results.*' => ['required', 'in:pending,won,lost,void'],
        ]);

        $results->settleManualItems($coupon, $data['results']);

        return back()->with('success', __('Results saved.'));
    }

    /**
     * Predictions for fixtures that are still open, grouped by fixture for the match picker.
     *
     * @return Collection<int, Collection<int, Prediction>>
     */
    private function openPredictionsByFixture(): Collection
    {
        return Prediction::query()
            ->whereHas('fixture', fn (Builder $fixture) => $fixture->openForPredictions())
            ->with('fixture.homeTeam', 'fixture.awayTeam', 'market')
            ->get()
            ->sortBy(fn (Prediction $prediction) => $prediction->fixture->kickoff_at)
            ->groupBy('fixture_id');
    }
}
