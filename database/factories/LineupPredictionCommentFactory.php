<?php

namespace Database\Factories;

use App\Models\LineupPrediction;
use App\Models\LineupPredictionComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LineupPredictionComment>
 */
class LineupPredictionCommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lineup_prediction_id' => LineupPrediction::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
