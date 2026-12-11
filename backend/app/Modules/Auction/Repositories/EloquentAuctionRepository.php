<?php

namespace App\Modules\Auction\Repositories;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\DataObjects\CreateAuctionData;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentAuctionRepository implements AuctionRepositoryContract
{
    public function create(CreateAuctionData $data, int $creatorId, AuctionStatus $status): Auction
    {
        return Auction::create([
            'created_by' => $creatorId,
            'title' => $data->title,
            'description' => $data->description,
            'base_price' => $data->basePrice,
            'min_increment' => $data->minIncrement,
            'current_price' => $data->basePrice,
            'bids_count' => 0,
            'status' => $status,
            'starts_at' => $data->startsAt,
            'ends_at' => $data->endsAt,
        ]);
    }

    public function find(int $id): ?Auction
    {
        return Auction::find($id);
    }

    public function findForUpdate(int $id): ?Auction
    {
        return Auction::query()->lockForUpdate()->find($id);
    }

    public function paginate(?AuctionStatus $status, CarbonInterface $now, int $perPage): LengthAwarePaginator
    {
        $query = Auction::query();

        match ($status) {
            AuctionStatus::Active => $query
                ->where('status', '!=', AuctionStatus::Finished)
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now)
                ->orderBy('ends_at'),
            AuctionStatus::Scheduled => $query
                ->where('status', '!=', AuctionStatus::Finished)
                ->where('starts_at', '>', $now)
                ->orderBy('starts_at'),
            AuctionStatus::Finished => $query
                ->where(fn (Builder $q) => $q
                    ->where('status', AuctionStatus::Finished)
                    ->orWhere('ends_at', '<=', $now))
                ->orderByDesc('ends_at'),
            null => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate($perPage);
    }

    public function addBid(Auction $auction, int $userId, string $amount): Bid
    {
        $bid = $auction->bids()->create([
            'user_id' => $userId,
            'amount' => $amount,
        ]);

        $auction->forceFill([
            'current_price' => $amount,
            'bids_count' => $auction->bids_count + 1,
            'highest_bidder_id' => $userId,
        ])->save();

        return $bid;
    }

    public function bidsFor(int $auctionId, int $perPage): LengthAwarePaginator
    {
        return Bid::query()
            ->where('auction_id', $auctionId)
            ->orderByDesc('amount')
            ->paginate($perPage);
    }

    public function save(Auction $auction): void
    {
        $auction->save();
    }

    public function idsToActivate(CarbonInterface $now): array
    {
        return Auction::query()
            ->where('status', AuctionStatus::Scheduled)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->pluck('id')
            ->all();
    }

    public function idsToClose(CarbonInterface $now): array
    {
        return Auction::query()
            ->where('status', '!=', AuctionStatus::Finished)
            ->where('ends_at', '<=', $now)
            ->pluck('id')
            ->all();
    }
}
