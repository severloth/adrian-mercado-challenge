<?php

namespace App\Modules\Auction\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BidPlaced implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $auctionId,
        public readonly array $bid,
        public readonly array $auction,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("auctions.{$this->auctionId}"),
            new Channel('auctions'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'bid.placed';
    }

    public function broadcastWith(): array
    {
        return ['bid' => $this->bid, 'auction' => $this->auction];
    }
}
