<?php

namespace App\Modules\Auction\Exceptions;

class AlreadyHighestBidderException extends AuctionDomainException
{
    public function __construct()
    {
        parent::__construct(__('auction.errors.already_highest_bidder'));
    }

    public function errorCode(): string
    {
        return 'auction.already_highest_bidder';
    }
}
