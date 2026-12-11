<?php

namespace App\Modules\Auction\Exceptions;

class BidTooLowException extends AuctionDomainException
{
    public function __construct(public readonly string $minimumAmount)
    {
        parent::__construct(__('auction.errors.bid_too_low', [
            'amount' => number_format((float) $minimumAmount, 2, ',', '.'),
        ]));
    }

    public function errorCode(): string
    {
        return 'auction.bid_too_low';
    }

    public function context(): array
    {
        return ['minimum_amount' => $this->minimumAmount];
    }
}
