<?php

namespace App\Modules\IAM\Providers;

use App\Modules\IAM\Contracts\UserDirectoryContract;
use App\Modules\IAM\Exceptions\InvalidCredentialsException;
use App\Modules\IAM\Services\EloquentUserDirectory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class IAMServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserDirectoryContract::class, EloquentUserDirectory::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/../Routes/api.php');

        $handler = $this->app->make(ExceptionHandler::class);

        $handler->renderable(
            fn (InvalidCredentialsException $e) => response()->json([
                'message' => $e->getMessage(),
                'code' => 'iam.invalid_credentials',
            ], 401)
        );

        $handler->renderable(
            fn (AuthenticationException $e) => response()->json([
                'message' => __('iam.errors.unauthenticated'),
                'code' => 'iam.unauthenticated',
            ], 401)
        );
    }
}
