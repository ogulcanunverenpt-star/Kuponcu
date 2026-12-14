<?php

namespace Database\Factories;

use App\Models\Fixture;
use App\Models\LineupPrediction;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LineupPrediction>
 */
class LineupPredictionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $formation = fake()->randomElement(LineupPrediction::FORMATIONS);

        return [
            'user_id' => User::factory(),
            'fixture_id' => Fixture::factory(),
            'team_id' => Team::factory(),
            'formation' => $formation,
            'players' => collect(range(1, LineupPrediction::STARTERS))
                ->map(fn (int $shirt): array => [
                    'player_id' => fake()->unique()->numberBetween(1000, 999999),
                    'name' => fake()->lastName(),
                    'position' => fake()->randomElement(['Goalkeeper', 'Defender', 'Midfielder', 'Attacker']),
                    'shirt_number' => $shirt,
                ])
                ->all(),
            'correct_count' => null,
            'elo_delta' => 0,
            'settled_at' => null,
        ];
    }

    public function settled(int $correct = 0): static
    {
        return $this->state(fn (): array => [
            'correct_count' => $correct,
            'elo_delta' => $correct * LineupPrediction::ELO_PER_CORRECT_PLAYER
                + ($correct === LineupPrediction::STARTERS ? LineupPrediction::ELO_PERFECT_BONUS : 0),
            'settled_at' => now(),
        ]);
    }
}
