<?php

namespace App\Modules\Auction\Exceptions;

class OwnerCannotBidException extends AuctionDomainException
{
    public function __construct()
    {
        parent::__construct(__('auction.errors.owner_cannot_bid'));
    }

    public function errorCode(): string
    {
        return 'auction.owner_cannot_bid';
    }
}
