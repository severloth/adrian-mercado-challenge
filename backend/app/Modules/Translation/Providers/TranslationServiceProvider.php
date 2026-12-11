<?php

namespace App\Modules\Translation\Providers;

use App\Modules\Translation\Contracts\TranslationLoaderContract;
use App\Modules\Translation\Services\CachedTranslationLoader;
use App\Modules\Translation\Services\ModuleTranslationLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\Translator;

class TranslationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../Config/translation.php', 'translation');

        $this->app->singleton(TranslationLoaderContract::class, fn (Application $app) => new CachedTranslationLoader(
            new ModuleTranslationLoader(app_path('Modules')),
            $app['cache.store'],
            $app['config']->get('translation.cache_ttl'),
        ));
    }

    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/../Routes/api.php');

        $this->callAfterResolving('translator', function (Translator $translator, Application $app) {
            $loader = $app->make(TranslationLoaderContract::class);

            foreach ($app['config']->get('translation.supported_locales') as $locale) {
                $translator->addLines($loader->load($locale), $locale);
            }
        });
    }
}
