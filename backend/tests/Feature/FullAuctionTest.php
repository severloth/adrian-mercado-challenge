<?php

use App\Modules\Auction\Events\AuctionClosed;
use App\Modules\Auction\Events\BidPlaced;
use Illuminate\Support\Facades\Event;

function registerUser(string $name, string $email): string
{
    return test()->postJson('/api/auth/register', [
        'name' => $name,
        'email' => $email,
        'password' => 'secreto123',
        'password_confirmation' => 'secreto123',
    ])->assertCreated()->json('token');
}

function actingWith(string $token)
{
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

it('runs a complete auction', function () {
    Event::fake([BidPlaced::class, AuctionClosed::class]);

    $seller = registerUser('Vendedora', 'vende@test.com');
    $ana = registerUser('Ana', 'ana@test.com');
    $bruno = registerUser('Bruno', 'bruno@test.com');

    $id = actingWith($seller)->postJson('/api/auctions', [
        'title' => 'Reloj Longines 1920',
        'description' => 'Caja de oro 18 k.',
        'base_price' => '1000',
        'min_increment' => '100',
        'starts_at' => now()->toIso8601String(),
        'ends_at' => now()->addHour()->toIso8601String(),
    ])->assertCreated()->assertJsonPath('status', 'active')->json('id');

    actingWith($ana)->postJson("/api/auctions/{$id}/bids", ['amount' => '1000'])->assertCreated();

    actingWith($bruno)->postJson("/api/auctions/{$id}/bids", ['amount' => '1050'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'auction.bid_too_low');

    actingWith($bruno)->postJson("/api/auctions/{$id}/bids", ['amount' => '1100'])->assertCreated();

    actingWith($seller)->postJson("/api/auctions/{$id}/bids", ['amount' => '2000'])->assertForbidden();

    $this->travel(2)->hours();

    actingWith($ana)->postJson("/api/auctions/{$id}/bids", ['amount' => '5000'])
        ->assertConflict()
        ->assertJsonPath('code', 'auction.not_active');

    $this->artisan('auctions:sync-statuses')->assertSuccessful();

    $this->getJson("/api/auctions/{$id}")
        ->assertOk()
        ->assertJsonPath('status', 'finished')
        ->assertJsonPath('current_price', '1100.00')
        ->assertJsonPath('bids_count', 2)
        ->assertJsonPath('winner.name', 'Bruno');

    $this->getJson("/api/auctions/{$id}/bids")->assertJsonCount(2, 'data');

    Event::assertDispatchedTimes(BidPlaced::class, 2);
    Event::assertDispatched(AuctionClosed::class);
});
