<?php

namespace App\Modules\Auction\Contracts;

use App\Modules\Auction\DataObjects\CreateAuctionData;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuctionRepositoryContract
{
    public function create(CreateAuctionData $data, int $creatorId, AuctionStatus $status): Auction;

    public function find(int $id): ?Auction;

    public function findForUpdate(int $id): ?Auction;

    public function paginate(?AuctionStatus $status, CarbonInterface $now, int $perPage): LengthAwarePaginator;

    public function addBid(Auction $auction, int $userId, string $amount): Bid;

    public function bidsFor(int $auctionId, int $perPage): LengthAwarePaginator;

    public function save(Auction $auction): void;

    public function idsToActivate(CarbonInterface $now): array;

    public function idsToClose(CarbonInterface $now): array;
}
