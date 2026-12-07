<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_login_and_see_low_balance_alert(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $admin = User::query()->where('email', 'admin@dantzystore.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Peringatan Saldo Supplier Menipis');
    }

    public function test_admin_margin_update_recalculates_sell_price_and_creates_audit_log(): void
    {
        $admin = User::query()->where('email', 'admin@dantzystore.test')->firstOrFail();
        $product = Product::query()->firstOrFail();

        $expectedSell = Product::calculateSellPrice($product->cost_price, 10.0);

        $this->actingAs($admin)
            ->patch(route('admin.products.update', $product), [
                'margin_percent' => 10.0,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertEquals($expectedSell, $product->sell_price);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'update_product_margin',
        ]);
    }

    public function test_admin_can_refund_failed_transaction_only_and_retry(): void
    {
        $admin = User::query()->where('email', 'admin@dantzystore.test')->firstOrFail();
        $failedTx = Transaction::query()->where('status', Transaction::STATUS_GAGAL)->firstOrFail();
        $successTx = Transaction::query()->where('status', Transaction::STATUS_SUKSES)->firstOrFail();

        // Cannot refund Sukses transaction
        $this->actingAs($admin)
            ->post(route('admin.transactions.refund', $successTx))
            ->assertSessionHas('error');

        $successTx->refresh();
        $this->assertEquals(Transaction::STATUS_SUKSES, $successTx->status);

        // Can refund Gagal transaction
        $this->actingAs($admin)
            ->post(route('admin.transactions.refund', $failedTx))
            ->assertSessionHas('success');

        $failedTx->refresh();
        $this->assertEquals(Transaction::STATUS_REFUND, $failedTx->status);
    }

    public function test_simulator_is_gated_by_demo_mode(): void
    {
        $admin = User::query()->where('email', 'admin@dantzystore.test')->firstOrFail();

        config(['topup.is_demo' => true]);
        // Guest cannot access internal simulator
        $this->get('/simulator')->assertRedirect('/admin/login');
        // Authenticated admin can access in demo mode
        $this->actingAs($admin)->get('/simulator')->assertStatus(200);

        config(['topup.is_demo' => false]);
        $this->actingAs($admin)->get('/simulator')->assertStatus(404);
    }

    public function test_reports_csv_export_works(): void
    {
        $admin = User::query()->where('email', 'admin@dantzystore.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.export'))
            ->assertStatus(200)
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
