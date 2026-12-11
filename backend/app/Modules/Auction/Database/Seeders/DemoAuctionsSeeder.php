<?php

namespace App\Modules\Auction\Database\Seeders;

use App\Modules\Auction\Enums\AuctionStatus;
use App\Modules\Auction\Models\Auction;
use App\Modules\IAM\Models\User;
use Illuminate\Database\Seeder;

class DemoAuctionsSeeder extends Seeder
{
    public function run(): void
    {
        if (Auction::query()->exists()) {
            return;
        }

        $users = User::query()
            ->whereIn('email', ['ana@demo.test', 'bruno@demo.test', 'carla@demo.test'])
            ->get()
            ->keyBy('email');

        $ana = $users['ana@demo.test'];
        $bruno = $users['bruno@demo.test'];
        $carla = $users['carla@demo.test'];

        $this->auction($ana, [
            'title' => 'Óleo sobre tela — Paisaje del Delta, c. 1950',
            'description' => "Óleo sobre tela firmado abajo a la derecha. 60 × 80 cm, marco de madera dorada original.\nPequeño craquelado en el ángulo superior izquierdo, sin faltantes. Procedencia: colección particular, Buenos Aires.",
            'base_price' => '180000.00',
            'min_increment' => '5000.00',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->addMinutes(25),
        ], [[$bruno, '180000.00'], [$carla, '185000.00'], [$bruno, '195000.00']]);

        $this->auction($bruno, [
            'title' => 'Ford Falcon Futura 1966',
            'description' => "Motor 221 original, caja de 3 velocidades al volante. 87.000 km reales con documentación.\nPintura restaurada en 2019, tapizado original con detalles en el asiento trasero. Papeles al día, listo para transferir.",
            'base_price' => '9500000.00',
            'min_increment' => '100000.00',
            'starts_at' => now()->subMinutes(30),
            'ends_at' => now()->addHours(3),
        ]);

        $this->auction($carla, [
            'title' => 'Juego de té de plata 900, seis piezas',
            'description' => "Tetera, cafetera, azucarera, lechera, bandeja y pinza. Plata 900 con punzón.\nPeso total 2,4 kg. Pequeña abolladura en la base de la lechera.",
            'base_price' => '420000.00',
            'min_increment' => '10000.00',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addMinutes(6),
        ], [[$ana, '420000.00']]);

        $this->auction($ana, [
            'title' => 'Reloj de bolsillo Longines, 1920',
            'description' => "Caja de oro 18 k, esfera de esmalte blanco con números arábigos. Funcionando, service en 2023.\nIncluye cadena de plata (no original).",
            'base_price' => '650000.00',
            'min_increment' => '15000.00',
            'starts_at' => now()->addMinutes(40),
            'ends_at' => now()->addHours(5),
        ]);

        $this->auction($bruno, [
            'title' => 'Sillón Luis XV tapizado en gobelino',
            'description' => 'Estructura de haya tallada, tapizado en gobelino de época con desgaste en los apoyabrazos.',
            'base_price' => '230000.00',
            'min_increment' => '10000.00',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ], [[$ana, '230000.00'], [$carla, '250000.00']], finished: true);
    }

    private function auction(User $seller, array $attributes, array $bids = [], bool $finished = false): void
    {
        $startsInFuture = $attributes['starts_at']->isFuture();

        $auction = Auction::create($attributes + [
            'created_by' => $seller->id,
            'current_price' => $attributes['base_price'],
            'status' => $startsInFuture ? AuctionStatus::Scheduled : AuctionStatus::Active,
        ]);

        foreach ($bids as $index => [$bidder, $amount]) {
            $auction->bids()->forceCreate([
                'user_id' => $bidder->id,
                'amount' => $amount,
                'created_at' => $attributes['starts_at']->copy()->addMinutes(($index + 1) * 7),
            ]);

            $auction->forceFill([
                'current_price' => $amount,
                'bids_count' => $auction->bids_count + 1,
                'highest_bidder_id' => $bidder->id,
            ])->save();
        }

        if ($finished) {
            $auction->forceFill([
                'status' => AuctionStatus::Finished,
                'winner_id' => $auction->highest_bidder_id,
                'closed_at' => $attributes['ends_at'],
            ])->save();
        }
    }
}
