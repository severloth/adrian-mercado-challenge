<?php

namespace App\Modules\Auction\DataObjects;

use Carbon\CarbonImmutable;

final readonly class CreateAuctionData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $basePrice,
        public string $minIncrement,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'],
            description: $data['description'],
            basePrice: bcadd((string) $data['base_price'], '0', 2),
            minIncrement: bcadd((string) $data['min_increment'], '0', 2),
            startsAt: CarbonImmutable::parse($data['starts_at'])->utc(),
            endsAt: CarbonImmutable::parse($data['ends_at'])->utc(),
        );
    }
}
