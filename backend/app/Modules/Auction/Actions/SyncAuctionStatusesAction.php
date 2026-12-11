<?php

namespace App\Modules\Auction\Actions;

use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Enums\AuctionStatus;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

class SyncAuctionStatusesAction
{
    use AsAction;

    public string $commandSignature = 'auctions:sync-statuses';

    public string $commandDescription = 'Activa las subastas que empezaron y cierra las que terminaron.';

    public function __construct(
        private readonly AuctionRepositoryContract $auctions,
        private readonly CloseAuctionAction $closeAuction,
    ) {}

    public function handle(): array
    {
        $now = now();
        $activated = 0;

        foreach ($this->auctions->idsToActivate($now) as $id) {
            $auction = $this->auctions->find($id);

            if ($auction !== null && $auction->status === AuctionStatus::Scheduled) {
                $auction->status = AuctionStatus::Active;
                $this->auctions->save($auction);
                $activated++;
            }
        }

        $closed = 0;

        foreach ($this->auctions->idsToClose($now) as $id) {
            if ($this->closeAuction->handle($id) !== null) {
                $closed++;
            }
        }

        return ['activated' => $activated, 'closed' => $closed];
    }

    public function asCommand(Command $command): void
    {
        $result = $this->handle();

        $command->info("Activadas: {$result['activated']} | Cerradas: {$result['closed']}");
    }
}
