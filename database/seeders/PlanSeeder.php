<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::firstOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'description' => 'Temel tahmin pazarları ve kısa bir kuponla başla.',
                'price' => 0,
                'currency' => 'NGN',
                'billing_period' => 'forever',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 1,
                'features' => [
                    'advanced_markets' => false,
                    'value_bets' => false,
                    'max_builder_selections' => 3,
                    'full_history' => false,
                ],
            ],
        );

        Plan::updateOrCreate(
            ['slug' => 'pro-weekly'],
            [
                'name' => 'Pro Weekly',
                'description' => 'Bir hafta boyunca tüm pazarlar, tam analiz ve 20 seçimlik kupon.',
                'price' => 5000,
                'currency' => 'NGN',
                'billing_period' => 'weekly',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 2,
                'features' => [
                    'advanced_markets' => true,
                    'value_bets' => true,
                    'max_builder_selections' => 20,
                    'full_history' => true,
                ],
            ],
        );

        Plan::updateOrCreate(
            ['slug' => 'pro-monthly'],
            [
                'name' => 'Pro Monthly',
                'description' => 'Tüm pazarlar ve tam masa, aylık ücretlendirme.',
                'price' => 15000,
                'currency' => 'NGN',
                'billing_period' => 'monthly',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 3,
                'features' => [
                    'advanced_markets' => true,
                    'value_bets' => true,
                    'max_builder_selections' => 20,
                    'full_history' => true,
                ],
            ],
        );

        Plan::updateOrCreate(
            ['slug' => 'pro-yearly'],
            [
                'name' => 'Pro Yearly',
                'description' => 'Tam sezon için tam masa, yıllık ücretlendirme.',
                'price' => 120000,
                'currency' => 'NGN',
                'billing_period' => 'yearly',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 4,
                'features' => [
                    'advanced_markets' => true,
                    'value_bets' => true,
                    'max_builder_selections' => 20,
                    'full_history' => true,
                ],
            ],
        );
    }
}
