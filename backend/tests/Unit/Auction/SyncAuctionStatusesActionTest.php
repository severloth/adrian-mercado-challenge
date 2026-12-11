<?php

use App\Modules\Auction\Actions\SyncAuctionStatusesAction;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use Illuminate\Support\Facades\Event;

beforeEach(fn () => Event::fake());

it('opens the auctions that started and closes the ones that ended', function () {
    $started = Auction::factory()->create(['status' => AuctionStatus::Scheduled]);
    $ended = Auction::factory()->expired()->create();

    $result = SyncAuctionStatusesAction::run();

    expect($result)->toBe(['activated' => 1, 'closed' => 1])
        ->and($started->fresh()->status)->toBe(AuctionStatus::Active)
        ->and($ended->fresh()->status)->toBe(AuctionStatus::Finished);
});

it('leaves alone the auctions that are not due yet', function () {
    $future = Auction::factory()->scheduled()->create();
    $running = Auction::factory()->create();

    expect(SyncAuctionStatusesAction::run())->toBe(['activated' => 0, 'closed' => 0])
        ->and($future->fresh()->status)->toBe(AuctionStatus::Scheduled)
        ->and($running->fresh()->status)->toBe(AuctionStatus::Active);
});
