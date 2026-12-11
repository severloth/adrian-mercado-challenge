<?php

namespace App\Modules\Translation\Contracts;

interface TranslationLoaderContract
{
    /** @return array<string, string> */
    public function load(string $locale): array;

    public function version(string $locale): string;
}