<?php

namespace App\Modules\Auction\Models;

use App\Modules\Auction\Database\Factories\AuctionFactory;
use App\Modules\Auction\Enums\AuctionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(AuctionFactory::class)]
class Auction extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'title',
        'description',
        'base_price',
        'min_increment',
        'current_price',
        'bids_count',
        'highest_bidder_id',
        'status',
        'starts_at',
        'ends_at',
        'winner_id',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'min_increment' => 'decimal:2',
            'current_price' => 'decimal:2',
            'bids_count' => 'integer',
            'status' => AuctionStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    public function statusAt(CarbonInterface $moment): AuctionStatus
    {
        if ($this->status === AuctionStatus::Finished || $moment->gte($this->ends_at)) {
            return AuctionStatus::Finished;
        }

        if ($moment->gte($this->starts_at)) {
            return AuctionStatus::Active;
        }

        return AuctionStatus::Scheduled;
    }

    public function hasBids(): bool
    {
        return $this->bids_count > 0;
    }
}
