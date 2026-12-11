<?php

use App\Modules\IAM\Actions\LogoutAction;
use App\Modules\IAM\Models\User;

it('revokes only the token in use, not the other devices', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop');
    $user->createToken('phone');
    $user->withAccessToken($current->accessToken);

    LogoutAction::run($user);

    expect($user->tokens()->pluck('name')->all())->toBe(['phone']);
});

it('requires being logged in', function () {
    $this->postJson('/api/auth/logout')->assertUnauthorized();
});
