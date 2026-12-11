<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class ListAuctionsAction
{
    use AsAction;

    private const PER_PAGE = 12;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(AuctionStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function getValidationAttributes(): array
    {
        return __('auction.attributes');
    }

    public function handle(?AuctionStatus $status): LengthAwarePaginator
    {
        return $this->auctions->paginate($status, now(), self::PER_PAGE);
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        $status = AuctionStatus::tryFrom((string) $request->validated('status'));

        return $this->presenter->auctionPage($this->handle($status));
    }
}
