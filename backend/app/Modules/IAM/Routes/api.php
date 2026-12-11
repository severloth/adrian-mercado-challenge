<?php

use App\Modules\IAM\Actions\LoginAction;
use App\Modules\IAM\Actions\LogoutAction;
use App\Modules\IAM\Actions\MeAction;
use App\Modules\IAM\Actions\RegisterAction;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', RegisterAction::class)->name('register');
    Route::post('/login', LoginAction::class)->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', LogoutAction::class)->name('logout');
        Route::get('/me', MeAction::class)->name('me');
    });
});
