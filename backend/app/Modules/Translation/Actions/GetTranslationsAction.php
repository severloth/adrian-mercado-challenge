<?php

namespace App\Modules\Translation\Actions;

use App\Modules\Translation\Contracts\TranslationLoaderContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lorisleiva\Actions\Concerns\AsAction;

class GetTranslationsAction
{
    use AsAction;

    public function __construct(private readonly TranslationLoaderContract $loader)
    {
    }

    /** @return array<string, string> */
    public function handle(string $locale): array
    {
        return $this->loader->load($locale);
    }

    public function asController(Request $request, string $locale): JsonResponse
    {
        $response = new JsonResponse($this->handle($locale));

        $response->setEtag(md5($response->getContent()));
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}