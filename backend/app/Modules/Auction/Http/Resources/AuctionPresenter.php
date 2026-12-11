<?php

namespace App\Modules\Auction\Http\Resources;

use App\Modules\Auction\Models\Auction;
use App\Modules\Auction\Models\Bid;
use App\Modules\IAM\Contracts\UserDirectoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class AuctionPresenter
{
    public function __construct(private readonly UserDirectoryContract $users) {}

    public function auction(Auction $auction): array
    {
        $names = $this->users->displayNames(AuctionResource::userIdsOf($auction));

        return (new AuctionResource($auction, $names))->toArray(request());
    }

    public function auctionPage(LengthAwarePaginator $paginator): JsonResponse
    {
        $ids = collect($paginator->items())
            ->flatMap(fn (Auction $auction) => AuctionResource::userIdsOf($auction))
            ->all();

        $names = $this->users->displayNames($ids);

        return PaginatedResponse::make($paginator, fn (Auction $auction) => new AuctionResource($auction, $names));
    }

    public function bid(Bid $bid): array
    {
        $names = $this->users->displayNames([$bid->user_id]);

        return (new BidResource($bid, $names[$bid->user_id] ?? null))->toArray(request());
    }

    public function bidPage(LengthAwarePaginator $paginator): JsonResponse
    {
        $ids = collect($paginator->items())->map(fn (Bid $bid) => $bid->user_id)->all();
        $names = $this->users->displayNames($ids);

        return PaginatedResponse::make($paginator, fn (Bid $bid) => new BidResource($bid, $names[$bid->user_id] ?? null));
    }
}
