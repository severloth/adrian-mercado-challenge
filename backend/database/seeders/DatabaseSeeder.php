<?php

namespace Database\Seeders;

use App\Modules\Auction\Database\Seeders\DemoAuctionsSeeder;
use App\Modules\IAM\Database\Seeders\DemoUsersSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            DemoUsersSeeder::class,
            DemoAuctionsSeeder::class,
        ]);
    }
}
