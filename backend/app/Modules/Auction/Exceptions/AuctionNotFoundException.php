<?php

namespace App\Modules\Auction\Exceptions;

class AuctionNotFoundException extends AuctionDomainException
{
    public function __construct(public readonly int $auctionId)
    {
        parent::__construct(__('auction.errors.not_found'));
    }

    public function errorCode(): string
    {
        return 'auction.not_found';
    }
}
