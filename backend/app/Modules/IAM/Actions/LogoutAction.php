<?php

namespace App\Modules\IAM\Actions;

use App\Modules\IAM\Models\User;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class LogoutAction
{
    use AsAction;

    public function handle(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function asController(ActionRequest $request): Response
    {
        $this->handle($request->user());

        return response()->noContent();
    }
}
