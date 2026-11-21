<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        return [
            'title' => fake()->company(),
            'category' => 'Energy',
            'country' => 'Romania',
            'images' => [],
            'description' => fake()->sentence(),
            'development_exposure' => 0,
            'market_liquidity' => 'moderate',
            'total_valuation' => 100000,
            'total_shares' => 100,
            'available_shares' => 100,
            'share_price' => 1000,
            'status' => 'active',
        ];
    }
}
