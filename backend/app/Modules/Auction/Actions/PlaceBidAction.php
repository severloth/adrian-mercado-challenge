<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Events\BidPlaced;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Http\Resources\AuctionPresenter;
use App\Modules\Auction\Services\BiddingRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class PlaceBidAction
{
    use AsAction;

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly BiddingRules $rules,
        private readonly AuctionPresenter $presenter,
    ) {}

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
        ];
    }

    public function getValidationAttributes(): array
    {
        return __('auction.attributes');
    }

    public function handle(int $auctionId, int $userId, string $amount): array
    {
        $amount = bcadd($amount, '0', 2);

        $result = DB::transaction(function () use ($auctionId, $userId, $amount) {
            $auction = $this->auctions->findForUpdate($auctionId)
                ?? throw new AuctionNotFoundException($auctionId);

            $this->rules->assertCanBid($auction, $userId, $amount, now());

            $bid = $this->auctions->addBid($auction, $userId, $amount);

            return ['bid' => $bid, 'auction' => $auction];
        }, 3);

        BidPlaced::dispatch(
            $auctionId,
            $this->presenter->bid($result['bid']),
            $this->presenter->auction($result['auction']),
        );

        Log::info('auction.bid_placed', [
            'auction_id' => $auctionId,
            'bid_id' => $result['bid']->id,
            'user_id' => $userId,
            'amount' => $amount,
        ]);

        return $result;
    }

    public function asController(ActionRequest $request, int $auction): JsonResponse
    {
        $result = $this->handle($auction, $request->user()->id, (string) $request->validated('amount'));

        return response()->json([
            'bid' => $this->presenter->bid($result['bid']),
            'auction' => $this->presenter->auction($result['auction']),
        ], 201);
    }
}
