<?php

use App\Modules\Auction\Actions\CloseAuctionAction;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Events\AuctionClosed;
use App\Modules\Auction\Models\Auction;
use App\Modules\IAM\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(fn () => Event::fake([AuctionClosed::class]));

it('closes the auction and the highest bidder wins', function () {
    $leader = User::factory()->create();
    $auction = Auction::factory()->expired()->create(['highest_bidder_id' => $leader->id, 'bids_count' => 3]);

    $closed = CloseAuctionAction::run($auction->id);

    expect($closed->status)->toBe(AuctionStatus::Finished)
        ->and($closed->winner_id)->toBe($leader->id)
        ->and($closed->closed_at)->not->toBeNull();
    Event::assertDispatched(AuctionClosed::class);
});

it('closes without a winner when nobody bid', function () {
    $auction = Auction::factory()->expired()->create();

    expect(CloseAuctionAction::run($auction->id)->winner_id)->toBeNull();
});

it('does nothing the second time (idempotent)', function () {
    $auction = Auction::factory()->expired()->create();
    CloseAuctionAction::run($auction->id);

    expect(CloseAuctionAction::run($auction->id))->toBeNull();
    Event::assertDispatchedTimes(AuctionClosed::class, 1);
});
