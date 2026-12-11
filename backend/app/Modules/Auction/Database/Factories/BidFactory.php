<?php

namespace App\Modules\Auction\Database\Factories;

use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;
use App\Modules\IAM\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BidFactory extends Factory
{
    protected $model = Bid::class;

    public function definition(): array
    {
        return [
            'auction_id' => Auction::factory(),
            'user_id' => User::factory(),
            'amount' => fake()->numberBetween(10, 500) * 1000,
        ];
    }
}
