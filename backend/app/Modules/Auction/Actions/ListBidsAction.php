<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class ListBidsAction
{
    use AsAction;

    private const PER_PAGE = 20;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function handle(int $auctionId): LengthAwarePaginator
    {
        if ($this->auctions->find($auctionId) === null) {
            throw new AuctionNotFoundException($auctionId);
        }

        return $this->auctions->bidsFor($auctionId, self::PER_PAGE);
    }

    public function asController(ActionRequest $request, int $auction): JsonResponse
    {
        return $this->presenter->bidPage($this->handle($auction));
    }
}
