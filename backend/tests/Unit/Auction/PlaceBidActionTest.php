<?php

use App\Modules\Auction\Actions\PlaceBidAction;
use App\Modules\Auction\Events\BidPlaced;
use App\Modules\Auction\Exceptions\AlreadyHighestBidderException;
use App\Modules\Auction\Exceptions\AuctionNotActiveException;
use App\Modules\Auction\Exceptions\BidTooLowException;
use App\Modules\Auction\Exceptions\OwnerCannotBidException;
use App\Modules\Auction\Models\Auction;
use App\Modules\IAM\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake([BidPlaced::class]);
    $this->auction = Auction::factory()->create(['base_price' => 1000, 'current_price' => 1000, 'min_increment' => 100]);
    $this->ana = User::factory()->create();
    $this->bruno = User::factory()->create();
});

it('accepts the base price as first bid and updates price, count and leader', function () {
    $result = PlaceBidAction::run($this->auction->id, $this->ana->id, '1000.00');

    expect($result['bid']->amount)->toBe('1000.00')
        ->and($result['auction']->current_price)->toBe('1000.00')
        ->and($result['auction']->bids_count)->toBe(1)
        ->and($result['auction']->highest_bidder_id)->toBe($this->ana->id);
    Event::assertDispatched(BidPlaced::class);
});

it('requires the next bid to add at least the minimum increment', function () {
    PlaceBidAction::run($this->auction->id, $this->ana->id, '1000.00');

    expect(fn () => PlaceBidAction::run($this->auction->id, $this->bruno->id, '1099.99'))
        ->toThrow(BidTooLowException::class);

    expect(PlaceBidAction::run($this->auction->id, $this->bruno->id, '1100.00')['auction']->highest_bidder_id)
        ->toBe($this->bruno->id);
});

it('rejects a first bid below the base price', function () {
    PlaceBidAction::run($this->auction->id, $this->ana->id, '999.99');
})->throws(BidTooLowException::class);

it('does not let the seller bid on their own lot', function () {
    PlaceBidAction::run($this->auction->id, $this->auction->created_by, '1000.00');
})->throws(OwnerCannotBidException::class);

it('does not let the leader outbid themselves', function () {
    PlaceBidAction::run($this->auction->id, $this->ana->id, '1000.00');
    PlaceBidAction::run($this->auction->id, $this->ana->id, '2000.00');
})->throws(AlreadyHighestBidderException::class);

it('rejects bids before the auction starts', function () {
    $scheduled = Auction::factory()->scheduled()->create();

    PlaceBidAction::run($scheduled->id, $this->ana->id, '999999.00');
})->throws(AuctionNotActiveException::class);

it('rejects bids after the end time, even before the scheduler closes it', function () {
    $expired = Auction::factory()->expired()->create();

    PlaceBidAction::run($expired->id, $this->ana->id, '999999.00');
})->throws(AuctionNotActiveException::class);

it('does not save anything nor announce it when the bid is rejected', function () {
    try {
        PlaceBidAction::run($this->auction->id, $this->ana->id, '10.00');
    } catch (BidTooLowException) {
    }

    expect($this->auction->fresh()->bids_count)->toBe(0);
    Event::assertNotDispatched(BidPlaced::class);
});
