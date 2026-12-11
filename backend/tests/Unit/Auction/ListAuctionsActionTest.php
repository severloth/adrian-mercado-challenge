<?php

use App\Modules\Auction\Actions\ListAuctionsAction;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;

it('filters by status and lists the active ones closing soonest first', function () {
    $later = Auction::factory()->create(['ends_at' => now()->addHours(3)]);
    $sooner = Auction::factory()->create(['ends_at' => now()->addMinutes(10)]);
    Auction::factory()->scheduled()->create();
    Auction::factory()->finished()->create();

    $page = ListAuctionsAction::run(AuctionStatus::Active);

    expect($page->pluck('id')->all())->toBe([$sooner->id, $later->id]);
});

it('counts as finished an auction whose time ran out even if it was not closed yet', function () {
    $expired = Auction::factory()->expired()->create();

    expect(ListAuctionsAction::run(AuctionStatus::Finished)->pluck('id')->all())->toBe([$expired->id])
        ->and(ListAuctionsAction::run(AuctionStatus::Active)->total())->toBe(0);
});

it('rejects an unknown status filter', function () {
    $this->getJson('/api/auctions?status=paused')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});
