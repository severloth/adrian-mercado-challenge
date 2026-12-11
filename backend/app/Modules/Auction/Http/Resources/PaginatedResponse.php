<?php

namespace App\Modules\Auction\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

final class PaginatedResponse
{
    public static function make(LengthAwarePaginator $paginator, callable $toResource): JsonResponse
    {
        $request = request();

        return new JsonResponse([
            'data' => collect($paginator->items())
                ->map(fn ($item) => $toResource($item)->toArray($request))
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
