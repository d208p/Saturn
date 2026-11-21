<?php

namespace Database\Factories;

use App\Models\BuyoutProposal;
use App\Models\BuyoutVote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BuyoutVoteFactory extends Factory
{
    protected $model = BuyoutVote::class;

    public function definition(): array
    {
        return [
            'buyout_proposal_id' => BuyoutProposal::factory(),
            'user_id' => User::factory(),
            'vote' => fake()->randomElement(['yes', 'no']),
            'weight' => 10,
        ];
    }
}
