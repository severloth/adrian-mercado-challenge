<?php

namespace App\Modules\Auction\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

abstract class AuctionDomainException extends RuntimeException implements ShouldntReport
{
    abstract public function errorCode(): string;

    public function context(): array
    {
        return [];
    }
}
