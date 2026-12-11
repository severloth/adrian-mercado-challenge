<?php

namespace App\Modules\Auction\Repositories;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\DataObjects\CreateAuctionData;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;

class CachedAuctionRepository implements AuctionRepositoryContract
{
    public function __construct(
        private readonly AuctionRepositoryContract $inner,
        private readonly CacheRepository $cache,
        private readonly ConnectionInterface $db,
        private readonly int $ttl,
    ) {}

    public static function key(int $id): string
    {
        return "auctions.{$id}";
    }

    public function create(CreateAuctionData $data, int $creatorId, AuctionStatus $status): Auction
    {
        return $this->inner->create($data, $creatorId, $status);
    }

    public function find(int $id): ?Auction
    {
        $attributes = $this->cache->remember(
            self::key($id),
            $this->ttl,
            fn () => $this->inner->find($id)?->getAttributes(),
        );

        return $attributes === null ? null : (new Auction)->newFromBuilder($attributes);
    }

    public function findForUpdate(int $id): ?Auction
    {
        return $this->inner->findForUpdate($id);
    }

    public function paginate(?AuctionStatus $status, CarbonInterface $now, int $perPage): LengthAwarePaginator
    {
        return $this->inner->paginate($status, $now, $perPage);
    }

    public function addBid(Auction $auction, int $userId, string $amount): Bid
    {
        $bid = $this->inner->addBid($auction, $userId, $amount);
        $this->forgetAfterCommit($auction->id);

        return $bid;
    }

    public function bidsFor(int $auctionId, int $perPage): LengthAwarePaginator
    {
        return $this->inner->bidsFor($auctionId, $perPage);
    }

    public function save(Auction $auction): void
    {
        $this->inner->save($auction);
        $this->forgetAfterCommit($auction->id);
    }

    public function idsToActivate(CarbonInterface $now): array
    {
        return $this->inner->idsToActivate($now);
    }

    public function idsToClose(CarbonInterface $now): array
    {
        return $this->inner->idsToClose($now);
    }

    private function forgetAfterCommit(int $id): void
    {
        $this->db->afterCommit(fn () => $this->cache->forget(self::key($id)));
    }
}
