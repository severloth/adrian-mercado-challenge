<?php

use App\Modules\Auction\Actions\CreateAuctionAction;
use App\Modules\Auction\Actions\ListAuctionsAction;
use App\Modules\Auction\Actions\ListBidsAction;
use App\Modules\Auction\Actions\PlaceBidAction;
use App\Modules\Auction\Actions\ShowAuctionAction;
use Illuminate\Support\Facades\Route;

Route::prefix('auctions')->name('auctions.')->group(function () {
    Route::get('/', ListAuctionsAction::class)->name('index');
    Route::get('/{auction}', ShowAuctionAction::class)->whereNumber('auction')->name('show');
    Route::get('/{auction}/bids', ListBidsAction::class)->whereNumber('auction')->name('bids.index');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', CreateAuctionAction::class)->name('store');
        Route::post('/{auction}/bids', PlaceBidAction::class)
            ->whereNumber('auction')
            ->middleware('throttle:30,1')
            ->name('bids.store');
    });
});
