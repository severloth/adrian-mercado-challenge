<?php

namespace App\Modules\Auction\Enums;

enum AuctionStatus: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Finished = 'finished';

    public function label(): string
    {
        return __("auction.status.{$this->value}");
    }
}
