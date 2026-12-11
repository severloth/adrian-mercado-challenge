<?php

use App\Modules\IAM\Actions\RegisterAction;
use App\Modules\IAM\DataObjects\RegisterUserData;
use App\Modules\IAM\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates the user with a hashed password', function () {
    $user = RegisterAction::run(new RegisterUserData('Ana Ferreyra', 'ana@test.com', 'secreto123'));

    expect($user->exists)->toBeTrue()
        ->and($user->password)->not->toBe('secreto123')
        ->and(Hash::check('secreto123', $user->password))->toBeTrue();
});

it('rejects an email that is already registered', function () {
    User::factory()->create(['email' => 'ana@test.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'Otra Ana',
        'email' => 'ana@test.com',
        'password' => 'secreto123',
        'password_confirmation' => 'secreto123',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('rejects a password confirmation that does not match', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'Ana',
        'email' => 'ana@test.com',
        'password' => 'secreto123',
        'password_confirmation' => 'otra-cosa',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
});
