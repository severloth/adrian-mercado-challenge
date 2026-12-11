<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Events\AuctionClosed;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use App\Modules\Auction\Models\Auction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\Concerns\AsAction;

class CloseAuctionAction
{
    use AsAction;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function handle(int $auctionId): ?Auction
    {
        $closed = DB::transaction(function () use ($auctionId) {
            $auction = $this->auctions->findForUpdate($auctionId);

            if ($auction === null
                || $auction->status === AuctionStatus::Finished
                || now()->lt($auction->ends_at)) {
                return null;
            }

            $auction->status = AuctionStatus::Finished;
            $auction->winner_id = $auction->highest_bidder_id;
            $auction->closed_at = now();

            $this->auctions->save($auction);

            return $auction;
        });

        if ($closed !== null) {
            AuctionClosed::dispatch($closed->id, $this->presenter->auction($closed));

            Log::info('auction.closed', [
                'auction_id' => $closed->id,
                'winner_id' => $closed->winner_id,
                'final_price' => $closed->current_price,
            ]);
        }

        return $closed;
    }
}
