<?php

use App\Modules\IAM\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns the logged in user without the password', function () {
    Sanctum::actingAs(User::factory()->create(['name' => 'Ana Ferreyra']));

    $this->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('name', 'Ana Ferreyra')
        ->assertJsonMissingPath('password');
});

it('answers 401 in spanish without a token', function () {
    $this->getJson('/api/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'iam.unauthenticated');
});
