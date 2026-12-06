<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Game;
use App\Models\PaymentCallback;
use App\Models\Product;
use App\Models\SupplierLog;
use App\Models\Transaction;
use App\Models\WhatsappLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopupTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_pages_load_successfully(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Dantzy');
        // Second request with database cache driver must unserialize safely
        config(['cache.default' => 'database']);
        $this->get('/')->assertStatus(200)->assertSee('Dantzy');
        $this->get('/')->assertStatus(200)->assertSee('Dantzy');

        $this->get('/game/mobile-legends')->assertStatus(200)->assertSee('Mobile Legends');
        $this->get('/cek-transaksi')->assertStatus(200);
        $this->get('/kalkulator')->assertStatus(200);
        $this->get('/ulasan')->assertStatus(200);
        $this->get('/kontak')->assertStatus(200);
        $this->get('/syarat-ketentuan')->assertStatus(200);
        $this->get('/kebijakan-privasi')->assertStatus(200);
    }

    public function test_nickname_check_valid_and_invalid_and_rate_limited(): void
    {
        $game = Game::query()->where('slug', 'mobile-legends')->firstOrFail();

        $this->postJson('/api/check-nickname', [
            'game_id' => $game->id,
            'target_id' => '12345678',
            'target_zone' => '2024',
        ])->assertStatus(200)->assertJson(['valid' => true]);

        $this->postJson('/api/check-nickname', [
            'game_id' => $game->id,
            'target_id' => 'invalid',
            'target_zone' => '2024',
        ])->assertStatus(200)->assertJson(['valid' => false]);

        // Rate limit is 10 per minute per IP (2 already used above)
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/api/check-nickname', [
                'game_id' => $game->id,
                'target_id' => '12345678',
                'target_zone' => '2024',
            ])->assertStatus(200);
        }

        $this->postJson('/api/check-nickname', [
            'game_id' => $game->id,
            'target_id' => '12345678',
            'target_zone' => '2024',
        ])->assertStatus(429);
    }

    public function test_guest_checkout_and_valid_callback_completes_end_to_end(): void
    {
        $game = Game::query()->where('slug', 'mobile-legends')->firstOrFail();
        $product = $game->products()->firstOrFail();

        $response = $this->post('/checkout', [
            'game_id' => $game->id,
            'product_id' => $product->id,
            'target_id' => '12345678',
            'target_zone' => '2024',
            'buyer_whatsapp' => '081234567890',
            'payment_method' => 'QRIS',
        ]);

        $tx = Transaction::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('invoice.show', $tx->invoice_no));
        $this->assertEquals(Transaction::STATUS_PENDING, $tx->status);
        $this->assertDatabaseHas('whatsapp_logs', ['transaction_id' => $tx->id, 'event_type' => 'created']);

        /** @var PaymentGatewayInterface $pg */
        $pg = app(PaymentGatewayInterface::class);
        $eventKey = 'EVT-TEST-001';
        $sig = $pg->signCallback($tx->invoice_no, $eventKey, 'PAID');

        $this->postJson('/api/callbacks/payment', [
            'invoice_no' => $tx->invoice_no,
            'event_key' => $eventKey,
            'status' => 'PAID',
        ], ['X-Callback-Signature' => $sig])
            ->assertStatus(200)
            ->assertJson(['status' => 'processed']);

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_SUKSES, $tx->status);
        $this->assertEquals(1, SupplierLog::query()->where('transaction_id', $tx->id)->count());
        $this->assertGreaterThanOrEqual(2, WhatsappLog::query()->where('transaction_id', $tx->id)->count());
    }

    public function test_duplicate_callback_is_idempotent_and_never_sends_twice(): void
    {
        $game = Game::query()->where('slug', 'free-fire')->firstOrFail();
        $product = $game->products()->firstOrFail();

        $this->post('/checkout', [
            'game_id' => $game->id,
            'product_id' => $product->id,
            'target_id' => '23456789',
            'buyer_whatsapp' => '081234567890',
            'payment_method' => 'QRIS',
        ]);

        $tx = Transaction::query()->latest('id')->firstOrFail();
        $pg = app(PaymentGatewayInterface::class);
        $eventKey = 'EVT-DUP-999';
        $sig = $pg->signCallback($tx->invoice_no, $eventKey, 'PAID');
        $payload = ['invoice_no' => $tx->invoice_no, 'event_key' => $eventKey, 'status' => 'PAID'];

        $this->postJson('/api/callbacks/payment', $payload, ['X-Callback-Signature' => $sig])
            ->assertStatus(200)
            ->assertJson(['status' => 'processed']);

        // Second identical callback
        $this->postJson('/api/callbacks/payment', $payload, ['X-Callback-Signature' => $sig])
            ->assertStatus(200)
            ->assertJson(['status' => 'duplicate_ignored']);

        $this->assertEquals(1, SupplierLog::query()->where('transaction_id', $tx->id)->count());
    }

    public function test_invalid_signature_callback_is_rejected_with_403_and_logged(): void
    {
        $tx = Transaction::query()->where('status', Transaction::STATUS_PENDING)->firstOrFail();

        $this->postJson('/api/callbacks/payment', [
            'invoice_no' => $tx->invoice_no,
            'event_key' => 'EVT-BAD-SIG',
            'status' => 'PAID',
        ], ['X-Callback-Signature' => 'wrong-signature'])
            ->assertStatus(403);

        $this->assertDatabaseHas('payment_callbacks', [
            'event_key' => 'EVT-BAD-SIG',
            'signature_valid' => false,
        ]);

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_PENDING, $tx->status);
    }

    public function test_supplier_pending_stays_diproses_and_poll_command_finalizes(): void
    {
        $game = Game::query()->where('slug', 'free-fire')->firstOrFail();
        $product = $game->products()->firstOrFail();

        $this->post('/checkout', [
            'game_id' => $game->id,
            'product_id' => $product->id,
            'target_id' => '12345999', // triggers sandbox pending
            'buyer_whatsapp' => '081234567890',
            'payment_method' => 'QRIS',
        ]);

        $tx = Transaction::query()->latest('id')->firstOrFail();
        $pg = app(PaymentGatewayInterface::class);
        $sig = $pg->signCallback($tx->invoice_no, 'EVT-PEND-1', 'PAID');

        $this->postJson('/api/callbacks/payment', [
            'invoice_no' => $tx->invoice_no,
            'event_key' => 'EVT-PEND-1',
            'status' => 'PAID',
        ], ['X-Callback-Signature' => $sig])->assertStatus(200);

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_DIPROSES, $tx->status);

        // Simulate 35 seconds elapsed so poll command picks it up
        Transaction::query()->where('id', $tx->id)->update(['updated_at' => now()->subSeconds(35)]);
        $this->artisan('transactions:poll-pending')->assertExitCode(0);

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_SUKSES, $tx->status);
    }

    public function test_overdue_pending_invoice_expires_automatically_and_late_callback_does_not_ship(): void
    {
        $tx = Transaction::query()->where('status', Transaction::STATUS_PENDING)->firstOrFail();
        $tx->update(['expired_at' => now()->subMinutes(5)]);

        $this->artisan('transactions:expire')->assertExitCode(0);

        $tx->refresh();
        $this->assertEquals(Transaction::STATUS_KEDALUWARSA, $tx->status);

        $pg = app(PaymentGatewayInterface::class);
        $sig = $pg->signCallback($tx->invoice_no, 'EVT-LATE-1', 'PAID');

        $this->postJson('/api/callbacks/payment', [
            'invoice_no' => $tx->invoice_no,
            'event_key' => 'EVT-LATE-1',
            'status' => 'PAID',
        ], ['X-Callback-Signature' => $sig])
            ->assertStatus(200)
            ->assertJson(['status' => 'expired_payment_logged']);

        $this->assertEquals(0, SupplierLog::query()->where('transaction_id', $tx->id)->count());
    }
}
