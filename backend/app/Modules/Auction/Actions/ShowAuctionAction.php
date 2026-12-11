<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use App\Modules\Auction\Models\Auction;
use Illuminate\Http\JsonResponse;
use Lorisleiva\Actions\Concerns\AsAction;

class ShowAuctionAction
{
    use AsAction;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function handle(int $auctionId): Auction
    {
        return $this->auctions->find($auctionId) ?? throw new AuctionNotFoundException($auctionId);
    }

    public function asController(int $auction): JsonResponse
    {
        return response()->json($this->presenter->auction($this->handle($auction)));
    }
}
