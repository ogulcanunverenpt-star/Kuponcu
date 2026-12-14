<?php

namespace Tests\Feature;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\FixtureStatus;
use App\Enums\PredictionStatus;
use App\Models\Coupon;
use App\Models\CouponItem;
use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\PredictionHistory;
use App\Models\PredictionMarket;
use App\Models\Role;
use App\Models\User;
use App\Services\Coupon\AiCouponGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CouponWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed();

        return User::factory()->create([
            'role_id' => Role::where('slug', Role::ADMIN)->value('id'),
            'email_verified_at' => now(),
        ]);
    }

    private function member(): User
    {
        $this->seed();

        return User::factory()->create(['email_verified_at' => now()]);
    }

    /**
     * @return Collection<int, Prediction>
     */
    private function openPredictions(int $count): Collection
    {
        $market = PredictionMarket::where('code', 'match_result')->firstOrFail();

        return collect(range(1, $count))->map(fn (int $day) => Prediction::factory()->create([
            'fixture_id' => Fixture::factory()->create([
                'status' => FixtureStatus::Scheduled,
                'kickoff_at' => now()->addDays($day),
            ])->id,
            'prediction_market_id' => $market->id,
            'outcome_label' => 'Home Win',
        ]));
    }

    public function test_manual_submission_stays_hidden_until_an_admin_approves_it(): void
    {
        $member = $this->member();
        $selections = $this->openPredictions(2);

        $this->actingAs($member)->post(route('coupons.store'), [
            'title' => 'Weekend pick',
            'total_odds' => 3.5,
            'stake' => 50,
            'items' => $selections->map(fn (Prediction $prediction) => ['prediction_id' => $prediction->id])->values()->all(),
        ])->assertRedirect(route('coupons.create'));

        $coupon = Coupon::firstOrFail();
        $this->assertSame(CouponStatus::Pending, $coupon->status);
        $this->assertSame(2, $coupon->items()->count());
        $this->assertSame($selections->first()->outcome_label, $coupon->items()->firstOrFail()->selection);
        $this->assertSame($selections->first()->fixture->fixtureLabel(), $coupon->items()->firstOrFail()->match_label);

        $this->get(route('coupons.index', ['type' => 'manual']))
            ->assertOk()
            ->assertDontSee('Weekend pick');

        $this->actingAs($this->admin())
            ->post(route('admin.coupons.approve', $coupon))
            ->assertRedirect();

        $this->get(route('coupons.index', ['type' => 'manual']))
            ->assertOk()
            ->assertSee('Weekend pick');
    }

    public function test_manual_form_offers_only_open_matches_as_selections(): void
    {
        $this->seed();
        $open = $this->openPredictions(1)->first();

        $this->actingAs($this->member())
            ->get(route('coupons.create'))
            ->assertOk()
            ->assertSee('name="items[0][prediction_id]"', false)
            ->assertSee($open->fixture->fixtureLabel())
            ->assertSee($open->outcome_label);
    }

    public function test_manual_submission_rejects_selections_for_closed_matches(): void
    {
        $this->seed();

        $closed = Prediction::factory()->create([
            'fixture_id' => Fixture::factory()->create([
                'status' => FixtureStatus::Finished,
                'kickoff_at' => now()->subDay(),
            ])->id,
            'prediction_market_id' => PredictionMarket::where('code', 'match_result')->firstOrFail()->id,
        ]);

        $this->actingAs($this->member())
            ->post(route('coupons.store'), [
                'total_odds' => 2,
                'items' => [['prediction_id' => $closed->id]],
            ])
            ->assertSessionHasErrors('items.0.prediction_id');

        $this->assertDatabaseCount('coupons', 0);
    }

    public function test_manual_submission_requires_odds_and_at_least_one_selection(): void
    {
        $this->actingAs($this->member())
            ->post(route('coupons.store'), ['total_odds' => 0.5, 'items' => []])
            ->assertSessionHasErrors(['total_odds', 'items']);

        $this->assertDatabaseCount('coupons', 0);
    }

    public function test_members_cannot_approve_coupons(): void
    {
        $coupon = Coupon::factory()->pending()->create();

        $this->actingAs($this->member())
            ->post(route('admin.coupons.approve', $coupon))
            ->assertForbidden();

        $this->assertSame(CouponStatus::Pending, $coupon->refresh()->status);
    }

    public function test_builder_offers_manual_coupon_submission_for_selected_predictions(): void
    {
        $member = $this->member();
        $selections = $this->openPredictions(2);

        $this->actingAs($member)
            ->withSession(['builder.selections' => $selections->pluck('id')->all()])
            ->get(route('builder.index'))
            ->assertOk()
            ->assertSee('action="'.route('coupons.store').'"', false)
            ->assertSee('name="items[1][prediction_id]" value="'.$selections->last()->id.'"', false)
            ->assertSee('name="total_odds"', false);
    }

    public function test_ai_generator_reports_why_no_coupon_when_history_is_missing(): void
    {
        $this->seed();

        $result = app(AiCouponGenerator::class)->generate();

        $this->assertNull($result['coupon']);
        $this->assertNotSame('', $result['reason']);
        $this->assertDatabaseCount('coupons', 0);
    }

    public function test_ai_generator_only_uses_calibrated_outcomes_from_real_history(): void
    {
        $this->seed();

        $market = PredictionMarket::where('code', 'match_result')->firstOrFail();

        // 30 settled picks at 60% probability, 18 won: hit rate matches the stated probability.
        foreach (range(1, 30) as $index) {
            PredictionHistory::create([
                'fixture_label' => 'History '.$index,
                'market_name' => $market->name,
                'market_category' => 'result',
                'outcome_label' => 'Home Win',
                'probability' => 60,
                'confidence' => 'medium',
                'snapshot' => ['source' => 'test'],
                'status' => $index <= 18 ? PredictionStatus::Won : PredictionStatus::Lost,
                'is_backtest' => false,
                'is_primary' => false,
                'kickoff_at' => now()->subDays(40),
                'settled_at' => now()->subDays(39),
            ]);
        }

        foreach (range(1, 2) as $day) {
            Prediction::factory()->create([
                'fixture_id' => Fixture::factory()->create(['kickoff_at' => now()->addDays($day)])->id,
                'prediction_market_id' => $market->id,
                'outcome_code' => 'home',
                'outcome_label' => 'Home Win',
                'probability' => 65,
            ]);
        }

        // Same market, but this outcome has no history, so it must never be picked.
        Prediction::factory()->create([
            'fixture_id' => Fixture::factory()->create(['kickoff_at' => now()->addDays(3)])->id,
            'prediction_market_id' => $market->id,
            'outcome_code' => 'away',
            'outcome_label' => 'Away Win',
            'probability' => 80,
        ]);

        $result = app(AiCouponGenerator::class)->generate();

        $this->assertNotNull($result['coupon']);
        $this->assertSame(CouponType::Ai, $result['coupon']->type);
        $this->assertSame(CouponStatus::Approved, $result['coupon']->status);
        $this->assertCount(2, $result['coupon']->items);
        $this->assertSame(['Home Win', 'Home Win'], $result['coupon']->items->pluck('selection')->all());
    }

    /**
     * @return array{0: Coupon, 1: Collection<int, CouponItem>}
     */
    private function approvedManualCoupon(User $owner, int $count = 2): array
    {
        $coupon = Coupon::factory()->create(['user_id' => $owner->id]);

        $items = $this->openPredictions($count)->map(fn (Prediction $prediction) => $coupon->items()->create([
            'prediction_id' => $prediction->id,
            'match_label' => $prediction->fixture->fixtureLabel(),
            'selection' => $prediction->outcome_label,
        ]));

        return [$coupon, $items];
    }

    public function test_owner_reports_selection_results_and_coupon_result_follows_them(): void
    {
        $owner = $this->member();
        [$coupon, $items] = $this->approvedManualCoupon($owner);

        $this->actingAs($owner)->post(route('coupons.results', $coupon), [
            'results' => [$items[0]->id => 'won', $items[1]->id => 'pending'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(PredictionStatus::Won, $items[0]->refresh()->status);
        $this->assertSame(PredictionStatus::Pending, $coupon->refresh()->result);
        $this->assertNull($coupon->settled_at);

        $this->actingAs($owner)->post(route('coupons.results', $coupon), [
            'results' => [$items[0]->id => 'won', $items[1]->id => 'won'],
        ])->assertRedirect();

        $this->assertSame(PredictionStatus::Won, $coupon->refresh()->result);
        $this->assertNotNull($coupon->settled_at);
    }

    public function test_one_lost_selection_loses_the_whole_coupon(): void
    {
        $owner = $this->member();
        [$coupon, $items] = $this->approvedManualCoupon($owner);

        $this->actingAs($owner)->post(route('coupons.results', $coupon), [
            'results' => [$items[0]->id => 'lost', $items[1]->id => 'won'],
        ])->assertRedirect();

        $this->assertSame(PredictionStatus::Lost, $coupon->refresh()->result);
    }

    public function test_other_members_cannot_report_results_for_someone_elses_coupon(): void
    {
        [$coupon, $items] = $this->approvedManualCoupon($this->member());

        $this->actingAs($this->member())
            ->post(route('coupons.results', $coupon), ['results' => [$items[0]->id => 'won']])
            ->assertForbidden();

        $this->assertSame(PredictionStatus::Pending, $items[0]->refresh()->status);
    }

    public function test_owner_sees_result_form_on_approved_coupon_in_their_submissions(): void
    {
        $owner = $this->member();
        [$coupon, $items] = $this->approvedManualCoupon($owner);

        $this->actingAs($owner)
            ->get(route('coupons.create'))
            ->assertOk()
            ->assertSee('name="results['.$items[0]->id.']"', false)
            ->assertSee(route('coupons.results', $coupon), false);
    }

    public function test_results_are_not_accepted_for_coupons_awaiting_approval(): void
    {
        $owner = $this->member();
        $coupon = Coupon::factory()->pending()->create(['user_id' => $owner->id]);
        $item = $coupon->items()->create([
            'match_label' => 'Arsenal vs Chelsea',
            'selection' => 'Home Win',
        ]);

        $this->actingAs($owner)
            ->post(route('coupons.results', $coupon), ['results' => [$item->id => 'won']])
            ->assertSessionHas('error');

        $this->assertSame(PredictionStatus::Pending, $item->refresh()->status);
    }

    public function test_ai_generator_counts_backtest_history_toward_calibration(): void
    {
        $this->seed();

        $market = PredictionMarket::where('code', 'match_result')->firstOrFail();

        foreach (range(1, 30) as $index) {
            PredictionHistory::create([
                'fixture_label' => 'Backtest '.$index,
                'market_name' => $market->name,
                'market_category' => 'result',
                'outcome_label' => 'Home Win',
                'probability' => 60,
                'confidence' => 'medium',
                'snapshot' => ['source' => 'backtest'],
                'status' => $index <= 18 ? PredictionStatus::Won : PredictionStatus::Lost,
                'is_backtest' => true,
                'is_primary' => false,
                'kickoff_at' => now()->subDays(40),
                'settled_at' => now()->subDays(39),
            ]);
        }

        foreach (range(1, 2) as $day) {
            Prediction::factory()->create([
                'fixture_id' => Fixture::factory()->create(['kickoff_at' => now()->addDays($day)])->id,
                'prediction_market_id' => $market->id,
                'outcome_code' => 'home',
                'outcome_label' => 'Home Win',
                'probability' => 65,
            ]);
        }

        $result = app(AiCouponGenerator::class)->generate();

        $this->assertNotNull($result['coupon']);
        $this->assertCount(2, $result['coupon']->items);
    }
}
