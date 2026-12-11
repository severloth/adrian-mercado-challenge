<?php

namespace App\Modules\IAM\Database\Seeders;

use App\Modules\IAM\Models\User;
use Illuminate\Database\Seeder;

class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['name' => 'Ana Ferreyra', 'email' => 'ana@demo.test'],
        ['name' => 'Bruno Castagnino', 'email' => 'bruno@demo.test'],
        ['name' => 'Carla Mendizábal', 'email' => 'carla@demo.test'],
    ];

    public function run(): void
    {
        foreach (self::USERS as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                ['name' => $user['name'], 'password' => 'password', 'email_verified_at' => now()],
            );
        }
    }
}
