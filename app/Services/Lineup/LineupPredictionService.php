<?php

namespace App\Services\Lineup;

use App\Enums\FixtureStatus;
use App\Models\Fixture;
use App\Models\LineupPrediction;
use App\Models\LineupPredictionComment;
use App\Models\Team;
use App\Models\User;
use App\Services\Football\ApiFootballProvider;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LineupPredictionService
{
    /** Cache lifetime for squads: they change rarely. */
    private const SQUAD_CACHE_SECONDS = 43200;

    /** Short cache lifetime so an empty pre-match response is not kept for long. */
    private const LINEUP_CACHE_SECONDS = 300;

    public function __construct(private readonly ApiFootballProvider $provider) {}

    /**
     * Predictions lock at kick-off: they are accepted only while the match is still scheduled.
     */
    public function isOpen(Fixture $fixture): bool
    {
        return $fixture->status === FixtureStatus::Scheduled
            && $fixture->kickoff_at?->isFuture() === true;
    }

    public function apiFixtureId(Fixture $fixture): ?int
    {
        $id = $fixture->external_payload['api_football_fixture_id'] ?? null;

        return $id ? (int) $id : null;
    }

    public function apiTeamId(Fixture $fixture, Team $team): ?int
    {
        $payload = $fixture->external_payload ?? [];

        if ($team->id === $fixture->home_team_id) {
            $id = $payload['api_football_home_id'] ?? null;
        } elseif ($team->id === $fixture->away_team_id) {
            $id = $payload['api_football_away_id'] ?? null;
        } else {
            return null;
        }

        return $id ? (int) $id : null;
    }

    /**
     * Squad players a member can pick from. Empty when the API key or team mapping is missing.
     *
     * @return list<array{id: int, name: string, position: ?string, number: ?int}>
     */
    public function squadFor(Fixture $fixture, Team $team): array
    {
        $apiTeamId = $this->apiTeamId($fixture, $team);

        if ($apiTeamId === null || blank(config('football.api_key'))) {
            return [];
        }

        return $this->provider->squad($apiTeamId, self::SQUAD_CACHE_SECONDS);
    }

    /**
     * @param  list<int>  $playerIds
     *
     * @throws ValidationException
     */
    public function save(User $user, Fixture $fixture, Team $team, string $formation, array $playerIds): LineupPrediction
    {
        if (! $this->isOpen($fixture)) {
            throw ValidationException::withMessages([
                'lineup' => __('Lineup predictions are closed for this match.'),
            ]);
        }

        if (! in_array($team->id, [$fixture->home_team_id, $fixture->away_team_id], true)) {
            throw ValidationException::withMessages([
                'team_id' => __('The selected team does not play in this match.'),
            ]);
        }

        $squad = collect($this->squadFor($fixture, $team))->keyBy('id');

        if ($squad->isEmpty()) {
            throw ValidationException::withMessages([
                'lineup' => __('The squad for this team is not available yet.'),
            ]);
        }

        $players = collect($playerIds)->map(function (int $playerId) use ($squad): array {
            $player = $squad->get($playerId);

            if ($player === null) {
                throw ValidationException::withMessages([
                    'players' => __('One or more selected players are not in this squad.'),
                ]);
            }

            return [
                'player_id' => $player['id'],
                'name' => $player['name'],
                'position' => $player['position'],
                'shirt_number' => $player['number'],
            ];
        })->values()->all();

        return LineupPrediction::updateOrCreate(
            ['user_id' => $user->id, 'fixture_id' => $fixture->id],
            [
                'team_id' => $team->id,
                'formation' => $formation,
                'players' => $players,
                'correct_count' => null,
                'elo_delta' => 0,
                'settled_at' => null,
            ],
        );
    }

    /**
     * Scores a prediction against the published starting XI of its team.
     * Each correct starter is worth ELO_PER_CORRECT_PLAYER, and a perfect XI gets a bonus.
     *
     * @param  list<int>  $actualStarterIds
     */
    public function settlePrediction(LineupPrediction $prediction, array $actualStarterIds): void
    {
        DB::transaction(function () use ($prediction, $actualStarterIds): void {
            $locked = LineupPrediction::query()->lockForUpdate()->find($prediction->id);

            if ($locked === null || $locked->settled_at !== null) {
                return;
            }

            $correct = count(array_intersect($locked->predictedPlayerIds(), $actualStarterIds));
            $perfect = $correct === LineupPrediction::STARTERS;

            $locked->forceFill([
                'correct_count' => $correct,
                'elo_delta' => $correct * LineupPrediction::ELO_PER_CORRECT_PLAYER
                    + ($perfect ? LineupPrediction::ELO_PERFECT_BONUS : 0),
                'settled_at' => now(),
            ])->save();
        });
    }

    /**
     * Settles every unsettled prediction of a fixture whose starting XI is published.
     * Returns the number of predictions settled.
     */
    public function settleFixture(Fixture $fixture): int
    {
        $apiFixtureId = $this->apiFixtureId($fixture);

        if ($apiFixtureId === null || blank(config('football.api_key'))) {
            return 0;
        }

        $predictions = LineupPrediction::query()
            ->where('fixture_id', $fixture->id)
            ->whereNull('settled_at')
            ->with('team')
            ->get();

        if ($predictions->isEmpty()) {
            return 0;
        }

        $startersByApiTeam = $this->startersByApiTeam($apiFixtureId);
        $settled = 0;

        foreach ($predictions as $prediction) {
            $apiTeamId = $this->apiTeamId($fixture, $prediction->team);
            $starters = $apiTeamId !== null ? ($startersByApiTeam[$apiTeamId] ?? null) : null;

            if ($starters === null) {
                continue;
            }

            $this->settlePrediction($prediction, $starters);
            $settled++;
        }

        return $settled;
    }

    /**
     * Fixtures that started within the last two days and still have unsettled lineup predictions.
     *
     * @return Collection<int, Fixture>
     */
    public function dueFixtures(int $limit = 50): Collection
    {
        return Fixture::query()
            ->whereHas('lineupPredictions', fn ($query) => $query->whereNull('settled_at'))
            ->where('kickoff_at', '<=', now())
            ->where('kickoff_at', '>=', now()->subDays(2))
            ->orderBy('kickoff_at')
            ->limit($limit)
            ->get();
    }

    public function addComment(User $user, LineupPrediction $prediction, string $body): LineupPredictionComment
    {
        return $prediction->comments()->create([
            'user_id' => $user->id,
            'body' => $body,
        ]);
    }

    /**
     * @return array<int, list<int>> Starting XI player ids keyed by API-Football team id.
     */
    private function startersByApiTeam(int $apiFixtureId): array
    {
        $starters = [];

        foreach ($this->provider->lineups($apiFixtureId, self::LINEUP_CACHE_SECONDS) as $entry) {
            $teamId = (int) ($entry['team']['id'] ?? 0);
            $ids = collect($entry['startXI'] ?? [])
                ->map(fn (array $slot): int => (int) ($slot['player']['id'] ?? 0))
                ->filter()
                ->values()
                ->all();

            if ($teamId > 0 && count($ids) === LineupPrediction::STARTERS) {
                $starters[$teamId] = $ids;
            }
        }

        return $starters;
    }
}
