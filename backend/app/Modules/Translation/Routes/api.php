<?php

use App\Modules\Translation\Actions\GetTranslationsAction;
use Illuminate\Support\Facades\Route;

Route::get('/translations/{locale}', GetTranslationsAction::class)
    ->whereIn('locale', config('translation.supported_locales'))
    ->name('translations.show');
