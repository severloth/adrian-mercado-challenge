<?php

use App\Modules\Auction\Actions\CreateAuctionAction;
use App\Modules\Auction\DataObjects\CreateAuctionData;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\IAM\Models\User;
use Laravel\Sanctum\Sanctum;

function auctionInput(array $overrides = []): array
{
    return [
        'title' => 'Reloj Longines 1920',
        'description' => 'Caja de oro 18 k.',
        'base_price' => '1000',
        'min_increment' => '100.5',
        'starts_at' => now()->toIso8601String(),
        'ends_at' => now()->addDay()->toIso8601String(),
        ...$overrides,
    ];
}

it('creates an open auction whose price starts at the base price', function () {
    $seller = User::factory()->create();

    $auction = CreateAuctionAction::run(CreateAuctionData::fromArray(auctionInput()), $seller->id);

    expect($auction->status)->toBe(AuctionStatus::Active)
        ->and($auction->created_by)->toBe($seller->id)
        ->and($auction->current_price)->toBe('1000.00')
        ->and($auction->min_increment)->toBe('100.50')
        ->and($auction->bids_count)->toBe(0);
});

it('leaves it scheduled when it starts later', function () {
    $data = CreateAuctionData::fromArray(auctionInput(['starts_at' => now()->addHour()->toIso8601String()]));

    expect(CreateAuctionAction::run($data, User::factory()->create()->id)->status)->toBe(AuctionStatus::Scheduled);
});

it('rejects an end date before the start date', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/auctions', auctionInput(['ends_at' => now()->subHour()->toIso8601String()]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.ends_at.0', __('auction.validation.ends_before_start'));
});

it('rejects a minimum increment of zero', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/auctions', auctionInput(['min_increment' => '0']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('min_increment');
});

it('requires being logged in', function () {
    $this->postJson('/api/auctions', auctionInput())->assertUnauthorized();
});
