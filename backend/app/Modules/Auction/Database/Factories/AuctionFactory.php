<?php

namespace App\Modules\Auction\Database\Factories;

use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use App\Modules\IAM\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuctionFactory extends Factory
{
    protected $model = Auction::class;

    public function definition(): array
    {
        $basePrice = fake()->numberBetween(10, 500) * 1000;

        return [
            'created_by' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'base_price' => $basePrice,
            'min_increment' => 500,
            'current_price' => $basePrice,
            'bids_count' => 0,
            'status' => AuctionStatus::Active,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status' => AuctionStatus::Scheduled,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(3),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => AuctionStatus::Active,
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subMinute(),
        ]);
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'status' => AuctionStatus::Finished,
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
            'closed_at' => now()->subHour(),
        ]);
    }
}
