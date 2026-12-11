<?php

namespace App\Modules\IAM\Actions;

use App\Modules\IAM\Exceptions\InvalidCredentialsException;
use App\Modules\IAM\Http\Resources\UserResource;
use App\Modules\IAM\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class LoginAction
{
    use AsAction;

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function getValidationAttributes(): array
    {
        return __('iam.attributes');
    }

    /** @return array{user: User, token: string} */
    public function handle(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException();
        }

        return [
            'user' => $user,
            'token' => $user->createToken('spa')->plainTextToken,
        ];
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        $result = $this->handle($request->validated('email'), $request->validated('password'));

        return response()->json([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ]);
    }
}