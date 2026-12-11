<?php

use App\Modules\Auction\Actions\ListBidsAction;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;

it('lists only the bids of that auction, highest first', function () {
    $auction = Auction::factory()->create();
    Bid::factory()->for($auction)->create(['amount' => 1000]);
    Bid::factory()->for($auction)->create(['amount' => 1500]);
    Bid::factory()->create(['amount' => 9000]);

    $amounts = ListBidsAction::run($auction->id)->pluck('amount')->all();

    expect($amounts)->toBe(['1500.00', '1000.00']);
});

it('fails when the auction does not exist', function () {
    ListBidsAction::run(999);
})->throws(AuctionNotFoundException::class);
