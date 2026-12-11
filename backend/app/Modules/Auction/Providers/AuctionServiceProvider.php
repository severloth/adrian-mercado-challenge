<?php

namespace App\Modules\Auction\Providers;

use App\Modules\Auction\Actions\SyncAuctionStatusesAction;
use App\Modules\Auction\Contracts\AuctionRepositoryContract;
use App\Modules\Auction\Exceptions\AlreadyHighestBidderException;
use App\Modules\Auction\Exceptions\AuctionDomainException;
use App\Modules\Auction\Exceptions\AuctionNotActiveException;
use App\Modules\Auction\Exceptions\AuctionNotFoundException;
use App\Modules\Auction\Exceptions\BidTooLowException;
use App\Modules\Auction\Exceptions\OwnerCannotBidException;
use App\Modules\Auction\Repositories\CachedAuctionRepository;
use App\Modules\Auction\Repositories\EloquentAuctionRepository;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuctionServiceProvider extends ServiceProvider
{
    private const CACHE_TTL_SECONDS = 60;

    private const HTTP_STATUS = [
        AuctionNotFoundException::class => 404,
        OwnerCannotBidException::class => 403,
        AuctionNotActiveException::class => 409,
        AlreadyHighestBidderException::class => 409,
        BidTooLowException::class => 422,
    ];

    public function register(): void
    {
        $this->app->bind(AuctionRepositoryContract::class, fn (Application $app) => new CachedAuctionRepository(
            new EloquentAuctionRepository(),
            $app['cache.store'],
            $app['db.connection'],
            self::CACHE_TTL_SECONDS,
        ));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/../Routes/api.php');

        $this->commands([SyncAuctionStatusesAction::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('auctions:sync-statuses')
                ->everyFiveSeconds()
                ->withoutOverlapping(1);
        });

        $handler = $this->app->make(ExceptionHandler::class);

        $handler->renderable(fn (AuctionDomainException $e) => response()->json(array_filter([
            'message' => $e->getMessage(),
            'code' => $e->errorCode(),
            'context' => $e->context() ?: null,
        ]), self::HTTP_STATUS[$e::class] ?? 409));
    }
}
