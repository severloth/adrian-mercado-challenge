<?php

namespace App\Modules\Auction\Exceptions;

use App\Modules\Auction\Enums\AuctionStatus;

class AuctionNotActiveException extends AuctionDomainException
{
    public function __construct(public readonly AuctionStatus $status)
    {
        parent::__construct(__(
            $status === AuctionStatus::Scheduled ? 'auction.errors.not_started' : 'auction.errors.finished'
        ));
    }

    public function errorCode(): string
    {
        return 'auction.not_active';
    }

    public function context(): array
    {
        return ['status' => $this->status->value];
    }
}
