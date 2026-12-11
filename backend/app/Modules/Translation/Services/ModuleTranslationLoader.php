<?php

namespace App\Modules\Translation\Services;

use App\Modules\Translation\Contracts\TranslationLoaderContract;
use Illuminate\Support\Arr;

class ModuleTranslationLoader implements TranslationLoaderContract
{
    public function __construct(private readonly string $modulesPath)
    {
    }

    public function load(string $locale): array
    {
        $translations = [];

        foreach ($this->files($locale) as $module => $file) {
            $lines = require $file;

            foreach (Arr::dot($lines) as $key => $text) {
                $translations["{$module}.{$key}"] = $text;
            }
        }

        ksort($translations);

        return $translations;
    }

    public function version(string $locale): string
    {
        $signature = '';

        foreach ($this->files($locale) as $file) {
            $signature .= $file . ':' . filemtime($file) . '|';
        }

        return md5($signature);
    }

    /** @return array<string, string> */
    private function files(string $locale): array
    {
        if (! preg_match('/^[a-z]{2}$/', $locale)) {
            return [];
        }

        $files = [];

        foreach (glob("{$this->modulesPath}/*/Lang/{$locale}.php") as $file) {
            $module = strtolower(basename(dirname($file, 2)));
            $files[$module] = $file;
        }

        return $files;
    }
}