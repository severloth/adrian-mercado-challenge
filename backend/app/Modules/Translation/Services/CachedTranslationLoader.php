<?php

namespace App\Modules\Translation\Services;

use App\Modules\Translation\Contracts\TranslationLoaderContract;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class CachedTranslationLoader implements TranslationLoaderContract
{
    public function __construct(
        private readonly TranslationLoaderContract $inner,
        private readonly CacheRepository $cache,
        private readonly int $ttl,
    ) {
    }

    public function load(string $locale): array
    {
        $key = "translations.{$locale}." . $this->version($locale);

        return $this->cache->remember($key, $this->ttl, fn () => $this->inner->load($locale));
    }

    public function version(string $locale): string
    {
        return $this->inner->version($locale);
    }
}