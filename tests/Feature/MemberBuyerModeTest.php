<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberBuyerModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_buyer_can_register_deposit_and_checkout_with_saldo(): void
    {
        $this->get('/leaderboard')->assertStatus(200);
        $this->get('/masuk')->assertStatus(200);
        $this->get('/daftar')->assertStatus(200);

        $this->post('/daftar', [
            'name' => 'Pembeli Baru',
            'email' => 'pembeli@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('member.dashboard'));

        /** @var User $buyer */
        $buyer = User::query()->where('email', 'pembeli@example.test')->firstOrFail();
        $this->assertEquals('member', $buyer->role);
        $this->assertEquals(0, $buyer->balance);

        // Deposit 100.000
        $this->actingAs($buyer)
            ->post(route('member.deposit.store'), [
                'amount' => 100000,
                'method' => 'QRIS',
            ])
            ->assertRedirect(route('member.deposit'));

        $buyer->refresh();
        $this->assertEquals(100000, $buyer->balance);

        // Checkout with SALDO
        $game = Game::query()->where('slug', 'free-fire')->firstOrFail();
        $product = $game->products()->firstOrFail();

        $this->actingAs($buyer)
            ->post('/checkout', [
                'game_id' => $game->id,
                'product_id' => $product->id,
                'target_id' => '23456789',
                'buyer_whatsapp' => '081234567890',
                'payment_method' => 'SALDO',
            ])
            ->assertRedirect();

        $tx = Transaction::query()->latest('id')->firstOrFail();
        $this->assertEquals(Transaction::STATUS_SUKSES, $tx->status);
        $this->assertEquals($buyer->id, $tx->user_id);

        $buyer->refresh();
        $this->assertEquals(100000 - $tx->total, $buyer->balance);
        $this->assertDatabaseHas('balance_mutations', [
            'user_id' => $buyer->id,
            'type' => 'purchase',
            'reference' => $tx->invoice_no,
        ]);
    }

    public function test_buyer_can_confirm_pending_invoice_payment_directly(): void
    {
        $game = Game::query()->where('slug', 'mobile-legends')->firstOrFail();
        $product = $game->products()->firstOrFail();

        $this->post('/checkout', [
            'game_id' => $game->id,
            'product_id' => $product->id,
            'target_id' => '12345678',
            'target_zone' => '2024',
            'buyer_whatsapp' => '081234567890',
            'payment_method' => 'QRIS',
        ]);

        $tx = Transaction::query()->latest('id')->firstOrFail();
        $this->assertEquals(Transaction::STATUS_PENDING, $tx->status);

        $this->post(route('invoice.confirm', $tx->invoice_no))
            ->assertRedirect(route('invoice.show', $tx->invoice_no));

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_SUKSES, $tx->status);
    }
}
