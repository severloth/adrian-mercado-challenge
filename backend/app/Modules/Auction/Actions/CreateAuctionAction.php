<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\DataObjects\CreateAuctionData;
use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use App\Modules\Auction\Models\Auction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class CreateAuctionAction
{
    use AsAction;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'min_increment' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'starts_at' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toIso8601String()],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    public function getValidationAttributes(): array
    {
        return __('auction.attributes');
    }

    public function getValidationMessages(): array
    {
        return [
            'starts_at.after_or_equal' => __('auction.validation.starts_in_past'),
            'ends_at.after' => __('auction.validation.ends_before_start'),
        ];
    }

    public function handle(CreateAuctionData $data, int $creatorId): Auction
    {
        $status = $data->startsAt->lte(now()) ? AuctionStatus::Active : AuctionStatus::Scheduled;

        $auction = $this->auctions->create($data, $creatorId, $status);

        Log::info('auction.created', ['auction_id' => $auction->id, 'created_by' => $creatorId]);

        return $auction;
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        $auction = $this->handle(CreateAuctionData::fromArray($request->validated()), $request->user()->id);

        return response()->json($this->presenter->auction($auction), 201);
    }
}
