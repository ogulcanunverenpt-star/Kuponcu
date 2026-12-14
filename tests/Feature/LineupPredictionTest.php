<?php

namespace Tests\Feature;

use App\Enums\FixtureStatus;
use App\Models\Fixture;
use App\Models\LineupPrediction;
use App\Models\Team;
use App\Models\User;
use App\Services\Lineup\LineupPredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LineupPredictionTest extends TestCase
{
    use RefreshDatabase;

    private const API_FIXTURE_ID = 9100;

    private const API_HOME_ID = 501;

    private const API_AWAY_ID = 502;

    private Fixture $fixture;

    private Team $home;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'football.api_key' => 'test-key',
            'football.base_url' => 'https://v3.football.api-sports.io',
        ]);

        $this->home = Team::factory()->create(['name' => 'Lineup Home']);
        $away = Team::factory()->create(['name' => 'Lineup Away']);

        $this->fixture = Fixture::factory()->create([
            'home_team_id' => $this->home->id,
            'away_team_id' => $away->id,
            'kickoff_at' => now()->addDay(),
            'external_payload' => [
                'api_football_fixture_id' => self::API_FIXTURE_ID,
                'api_football_home_id' => self::API_HOME_ID,
                'api_football_away_id' => self::API_AWAY_ID,
            ],
        ]);
    }

    public function test_save_rejects_a_prediction_after_kickoff(): void
    {
        $this->fakeSquad(self::API_HOME_ID, range(1, 11));
        $this->fixture->update(['kickoff_at' => now()->subMinute(), 'status' => FixtureStatus::Live]);

        $this->expectException(ValidationException::class);

        app(LineupPredictionService::class)->save(
            User::factory()->create(),
            $this->fixture,
            $this->home,
            '4-4-2',
            range(1, 11),
        );
    }

    public function test_save_rejects_players_outside_the_squad(): void
    {
        $this->fakeSquad(self::API_HOME_ID, range(1, 11));

        $this->expectException(ValidationException::class);

        app(LineupPredictionService::class)->save(
            User::factory()->create(),
            $this->fixture,
            $this->home,
            '4-4-2',
            [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 999],
        );
    }

    public function test_save_stores_the_chosen_starting_xi_and_replaces_an_earlier_pick(): void
    {
        $this->fakeSquad(self::API_HOME_ID, range(1, 15));
        $user = User::factory()->create();
        $service = app(LineupPredictionService::class);

        $service->save($user, $this->fixture, $this->home, '4-3-3', range(1, 11));
        $prediction = $service->save($user, $this->fixture, $this->home, '4-4-2', range(5, 15));

        $this->assertSame(1, LineupPrediction::query()->count());
        $this->assertSame('4-4-2', $prediction->formation);
        $this->assertSame(range(5, 15), $prediction->predictedPlayerIds());
    }

    public function test_settlement_awards_four_elo_per_correct_starter_and_a_bonus_for_a_perfect_xi(): void
    {
        $this->fakeSquad(self::API_HOME_ID, range(1, 15));
        $this->fakeLineups(startingXi: range(1, 11));
        $this->fixture->update(['status' => FixtureStatus::Finished, 'kickoff_at' => now()->subHours(3)]);

        $perfect = LineupPrediction::factory()->create([
            'fixture_id' => $this->fixture->id,
            'team_id' => $this->home->id,
            'players' => $this->playersFrom(range(1, 11)),
        ]);
        $partial = LineupPrediction::factory()->create([
            'fixture_id' => $this->fixture->id,
            'team_id' => $this->home->id,
            'players' => $this->playersFrom([1, 2, 3, 12, 13, 14, 15, 4, 5, 6, 7]),
        ]);

        $settled = app(LineupPredictionService::class)->settleFixture($this->fixture);

        $this->assertSame(2, $settled);
        $this->assertSame(64, $perfect->fresh()->elo_delta);
        $this->assertSame(11, $perfect->fresh()->correct_count);
        $this->assertSame(7, $partial->fresh()->correct_count);
        $this->assertSame(28, $partial->fresh()->elo_delta);
    }

    public function test_settlement_is_idempotent_and_does_not_rescore_settled_predictions(): void
    {
        $this->fakeSquad(self::API_HOME_ID, range(1, 15));
        $this->fakeLineups(startingXi: range(1, 11));
        $this->fixture->update(['status' => FixtureStatus::Finished, 'kickoff_at' => now()->subHours(3)]);

        $prediction = LineupPrediction::factory()->create([
            'fixture_id' => $this->fixture->id,
            'team_id' => $this->home->id,
            'players' => $this->playersFrom(range(1, 11)),
        ]);
        $service = app(LineupPredictionService::class);

        $service->settleFixture($this->fixture);
        $firstSettledAt = $prediction->fresh()->settled_at;

        $this->assertSame(0, $service->settleFixture($this->fixture));
        $this->assertEquals($firstSettledAt, $prediction->fresh()->settled_at);
        $this->assertSame(64, $prediction->fresh()->elo_delta);
    }

    /**
     * @param  iterable<int>  $playerIds
     */
    private function fakeSquad(int $apiTeamId, iterable $playerIds): void
    {
        $players = collect($playerIds)->map(fn (int $id): array => [
            'id' => $id,
            'name' => 'Player '.$id,
            'position' => 'Midfielder',
            'number' => $id,
        ])->values()->all();

        Http::fake([
            'v3.football.api-sports.io/players/squads*' => Http::response([
                'response' => [['team' => ['id' => $apiTeamId], 'players' => $players]],
                'errors' => [],
            ]),
        ]);
    }

    /**
     * @param  list<int>  $startingXi
     */
    private function fakeLineups(array $startingXi): void
    {
        $startXI = collect($startingXi)->map(fn (int $id): array => ['player' => ['id' => $id]])->all();

        Http::fake([
            'v3.football.api-sports.io/fixtures/lineups*' => Http::response([
                'response' => [
                    ['team' => ['id' => self::API_HOME_ID], 'startXI' => $startXI],
                    ['team' => ['id' => self::API_AWAY_ID], 'startXI' => []],
                ],
                'errors' => [],
            ]),
        ]);
    }

    /**
     * @param  list<int>  $playerIds
     * @return list<array{player_id: int, name: string, position: string, shirt_number: int}>
     */
    private function playersFrom(array $playerIds): array
    {
        return collect($playerIds)->map(fn (int $id): array => [
            'player_id' => $id,
            'name' => 'Player '.$id,
            'position' => 'Midfielder',
            'shirt_number' => $id,
        ])->values()->all();
    }
}
