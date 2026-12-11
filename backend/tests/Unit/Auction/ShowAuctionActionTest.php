<?php

use App\Modules\Auction\Actions\ShowAuctionAction;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Models\Auction;

it('returns the auction', function () {
    $auction = Auction::factory()->create(['title' => 'Reloj Longines 1920']);

    expect(ShowAuctionAction::run($auction->id)->title)->toBe('Reloj Longines 1920');
});

it('fails when the auction does not exist', function () {
    ShowAuctionAction::run(999);
})->throws(AuctionNotFoundException::class);

it('answers 404 with the error code through the API', function () {
    $this->getJson('/api/auctions/999')
        ->assertNotFound()
        ->assertJsonPath('code', 'auction.not_found');
});

it('returns the auction from the cache on the second read', function () {
    config(['cache.stores.array.serialize' => true]);
    app('cache')->forgetDriver('array');

    $auction = Auction::factory()->create(['title' => 'Reloj Longines 1920', 'base_price' => '1500.00', 'current_price' => '1500.00']);

    ShowAuctionAction::run($auction->id);
    $cached = ShowAuctionAction::run($auction->id);

    expect($cached)->toBeInstanceOf(Auction::class)
        ->and($cached->title)->toBe('Reloj Longines 1920')
        ->and($cached->current_price)->toBe('1500.00');
});
