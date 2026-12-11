<?php

namespace App\Modules\IAM\Actions;

use App\Modules\IAM\Http\Resources\UserResource;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class MeAction
{
    use AsAction;

    public function asController(ActionRequest $request): UserResource
    {
        return new UserResource($request->user());
    }
}
