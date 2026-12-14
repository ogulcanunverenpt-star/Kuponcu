<?php

namespace Database\Factories;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => CouponType::Manual,
            'title' => fake()->words(3, true),
            'status' => CouponStatus::Approved,
            'total_odds' => fake()->randomFloat(2, 1.5, 12),
            'stake' => fake()->randomFloat(2, 5, 100),
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => CouponStatus::Pending, 'approved_at' => null]);
    }

    public function ai(): static
    {
        return $this->state(fn (): array => ['type' => CouponType::Ai, 'user_id' => null, 'total_odds' => null, 'stake' => null]);
    }
}
