<?php

namespace App\Modules\Auction\Http\Resources;

use App\Modules\Auction\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BidResource extends JsonResource
{
    public function __construct(Bid $bid, private readonly ?string $bidderName = null)
    {
        parent::__construct($bid);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'auction_id' => $this->auction_id,
            'amount' => $this->amount,
            'bidder' => ['id' => $this->user_id, 'name' => $this->bidderName],
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
