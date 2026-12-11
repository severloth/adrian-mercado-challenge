<?php

namespace App\Modules\Auction\Http\Resources;

use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Services\BiddingRules;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuctionResource extends JsonResource
{
    public function __construct(Auction $auction, private readonly array $userNames = [])
    {
        parent::__construct($auction);
    }

    public function toArray(Request $request): array
    {
        $now = now();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'base_price' => $this->base_price,
            'min_increment' => $this->min_increment,
            'current_price' => $this->current_price,
            'minimum_next_bid' => app(BiddingRules::class)->minimumNextBid($this->resource),
            'bids_count' => $this->bids_count,
            'status' => $this->statusAt($now)->value,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at->toIso8601ZuluString(),
            'closed_at' => $this->closed_at?->toIso8601ZuluString(),
            'seller' => $this->user($this->created_by),
            'highest_bidder' => $this->user($this->highest_bidder_id),
            'winner' => $this->user($this->winner_id),
            'server_time' => $now->toIso8601ZuluString(),
        ];
    }

    private function user(?int $id): ?array
    {
        return $id === null ? null : ['id' => $id, 'name' => $this->userNames[$id] ?? null];
    }

    public static function userIdsOf(Auction $auction): array
    {
        return [$auction->created_by, $auction->highest_bidder_id, $auction->winner_id];
    }
}
