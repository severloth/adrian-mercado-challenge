<?php

namespace App\Modules\Auction\Services;

use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Exceptions\AlreadyHighestBidderException;
use App\Modules\Auction\Exceptions\AuctionNotActiveException;
use App\Modules\Auction\Exceptions\BidTooLowException;
use App\Modules\Auction\Exceptions\OwnerCannotBidException;
use App\Modules\Auction\Models\Auction;
use Carbon\CarbonInterface;

class BiddingRules
{
    public function minimumNextBid(Auction $auction): string
    {
        if (! $auction->hasBids()) {
            return $auction->base_price;
        }

        return bcadd($auction->current_price, $auction->min_increment, 2);
    }

    public function assertCanBid(Auction $auction, int $userId, string $amount, CarbonInterface $now): void
    {
        $status = $auction->statusAt($now);

        if ($status !== AuctionStatus::Active) {
            throw new AuctionNotActiveException($status);
        }

        if ($auction->created_by === $userId) {
            throw new OwnerCannotBidException();
        }

        if ($auction->highest_bidder_id === $userId) {
            throw new AlreadyHighestBidderException();
        }

        $minimum = $this->minimumNextBid($auction);

        if (bccomp($amount, $minimum, 2) < 0) {
            throw new BidTooLowException($minimum);
        }
    }
}
