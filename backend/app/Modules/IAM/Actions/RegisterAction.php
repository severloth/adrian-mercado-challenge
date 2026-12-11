<?php

namespace App\Modules\IAM\Actions;

use App\Modules\IAM\DataObjects\RegisterUserData;
use App\Modules\IAM\Http\Resources\UserResource;
use App\Modules\IAM\Models\User;
use Illuminate\Http\JsonResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

class RegisterAction
{
    use AsAction;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function getValidationAttributes(): array
    {
        return __('iam.attributes');
    }

    public function handle(RegisterUserData $data): User
    {
        return User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        $user = $this->handle(RegisterUserData::fromArray($request->validated()));

        return response()->json([
            'user' => new UserResource($user),
            'token' => $user->createToken('spa')->plainTextToken,
        ], 201);
    }
}
