<?php

namespace App\Models;

use Database\Factories\LineupPredictionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A member's predicted starting XI for one team in one fixture.
 *
 * Each player entry is ['player_id' => int, 'name' => string, 'position' => ?string, 'shirt_number' => ?int].
 * player_id is the API-Football player id so it can be compared with the real lineup.
 */
#[Fillable(['user_id', 'fixture_id', 'team_id', 'formation', 'players', 'correct_count', 'elo_delta', 'settled_at'])]
class LineupPrediction extends Model
{
    /** @use HasFactory<LineupPredictionFactory> */
    use HasFactory;

    /** @var list<string> */
    public const FORMATIONS = ['4-3-3', '4-4-2', '4-2-3-1', '3-5-2', '3-4-3', '5-3-2', '4-5-1', '5-4-1'];

    public const STARTERS = 11;

    /** Elo awarded per correctly predicted starter. */
    public const ELO_PER_CORRECT_PLAYER = 4;

    /** Extra Elo for a perfect XI. */
    public const ELO_PERFECT_BONUS = 20;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'players' => 'array',
            'correct_count' => 'integer',
            'elo_delta' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(LineupPredictionComment::class)->oldest();
    }

    /**
     * @return list<int>
     */
    public function predictedPlayerIds(): array
    {
        return array_map(fn (array $player): int => (int) $player['player_id'], $this->players ?? []);
    }
}
