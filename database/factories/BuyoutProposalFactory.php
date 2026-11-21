<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\BuyoutProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

class BuyoutProposalFactory extends Factory
{
    protected $model = BuyoutProposal::class;

    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'buyer_name' => fake()->company(),
            'offered_amount' => 150000,
            'voting_ends_at' => now()->addDays(7),
            'status' => 'voting',
        ];
    }
}
