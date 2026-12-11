<?php

use App\Modules\IAM\Actions\LoginAction;
use App\Modules\IAM\Exceptions\InvalidCredentialsException;
use App\Modules\IAM\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'ana@test.com', 'password' => 'secreto123']);
});

it('returns the user and a token that belongs to them', function () {
    $result = LoginAction::run('ana@test.com', 'secreto123');

    expect($result['user']->id)->toBe($this->user->id)
        ->and($result['token'])->toBeString()
        ->and($this->user->tokens()->count())->toBe(1);
});

it('rejects a wrong password', function () {
    LoginAction::run('ana@test.com', 'otra');
})->throws(InvalidCredentialsException::class);

it('rejects an email that does not exist, with the same error', function () {
    LoginAction::run('nadie@test.com', 'secreto123');
})->throws(InvalidCredentialsException::class);

it('answers 401 with a spanish message through the API', function () {
    $this->postJson('/api/auth/login', ['email' => 'ana@test.com', 'password' => 'otra'])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'iam.invalid_credentials')
        ->assertJsonPath('message', __('iam.errors.invalid_credentials'));
});
