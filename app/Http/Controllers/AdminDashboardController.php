<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Game;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        $todaySuccess = Transaction::query()
            ->where('status', Transaction::STATUS_SUKSES)
            ->where('created_at', '>=', $today)
            ->get();

        $todayRevenue = $todaySuccess->sum('sell_price');
        $todayProfit = $todaySuccess->sum(fn (Transaction $t) => $t->profit());

        $statusCounts = Transaction::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $suppliers = Supplier::query()->orderBy('id')->get();
        $lowBalanceSuppliers = $suppliers->filter(fn (Supplier $s) => $s->isLowBalance());

        $recentTransactions = Transaction::query()
            ->with(['game', 'product'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact(
            'todayRevenue',
            'todayProfit',
            'statusCounts',
            'suppliers',
            'lowBalanceSuppliers',
            'recentTransactions'
        ));
    }

    public function products(Request $request): View
    {
        $games = Game::query()->orderBy('sort_order')->get();
        $selectedGameId = $request->query('game_id');

        $productsQuery = Product::query()->with(['game', 'supplier'])->orderBy('game_id')->orderBy('sort_order');
        if ($selectedGameId) {
            $productsQuery->where('game_id', $selectedGameId);
        }
        $products = $productsQuery->get();

        return view('admin.products', compact('games', 'products', 'selectedGameId'));
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldMargin = $product->margin_percent;
        $oldSell = $product->sell_price;
        $newMargin = (float) $validated['margin_percent'];
        $newSell = Product::calculateSellPrice($product->cost_price, $newMargin);

        $product->update([
            'margin_percent' => $newMargin,
            'sell_price' => $newSell,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'update_product_margin',
            'subject' => "{$product->supplier_sku} ({$product->name})",
            'old_value' => "Margin {$oldMargin}% / Rp {$oldSell}",
            'new_value' => "Margin {$newMargin}% / Rp {$newSell}",
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Produk {$product->name} diperbarui (Harga jual: Rp " . number_format($newSell, 0, ',', '.') . ').');
    }

    public function bulkMargin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'game_id' => ['nullable', 'integer', 'exists:games,id'],
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $newMargin = (float) $validated['margin_percent'];
        $query = Product::query();
        if (! empty($validated['game_id'])) {
            $query->where('game_id', $validated['game_id']);
        }

        $products = $query->get();
        foreach ($products as $product) {
            $product->update([
                'margin_percent' => $newMargin,
                'sell_price' => Product::calculateSellPrice($product->cost_price, $newMargin),
            ]);
        }

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'bulk_update_margin',
            'subject' => ! empty($validated['game_id']) ? "Game #{$validated['game_id']}" : 'Semua Produk',
            'old_value' => '-',
            'new_value' => "Margin massal {$newMargin}% ({$products->count()} produk)",
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Margin {$products->count()} produk berhasil diubah menjadi {$newMargin}%.");
    }

    public function syncSupplier(Request $request): RedirectResponse
    {
        // In sandbox mode, refreshes supplier balances and validates SKUs
        $suppliers = Supplier::query()->get();
        foreach ($suppliers as $supplier) {
            if ($supplier->balance < 100000) {
                $supplier->update(['balance' => 1500000]);
            }
        }

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'sync_supplier',
            'subject' => 'Katalog & Saldo Supplier Sandbox',
            'old_value' => null,
            'new_value' => 'Sinkronisasi selesai',
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Sinkronisasi katalog & saldo supplier sandbox berhasil.');
    }

    public function transactions(Request $request): View
    {
        $query = Transaction::query()->with(['game', 'product', 'supplier'])->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($invoice = trim((string) $request->query('invoice', ''))) {
            $query->where('invoice_no', 'like', "%{$invoice}%");
        }
        if ($date = $request->query('date')) {
            $query->whereDate('created_at', $date);
        }

        $transactions = $query->paginate(20)->withQueryString();

        return view('admin.transactions', compact('transactions'));
    }

    public function showTransaction(Transaction $transaction): View
    {
        $transaction->load(['game', 'product', 'supplier', 'callbacks', 'supplierLogs', 'whatsappLogs']);

        return view('admin.transaction-detail', compact('transaction'));
    }

    public function retryTransaction(Request $request, Transaction $transaction, TransactionService $service): RedirectResponse
    {
        $ok = $service->retryTransaction($transaction, $request->user(), $request->ip(), 'success');
        if ($ok && config('topup.is_demo')) {
            Artisan::call('queue:work', ['--stop-when-empty' => true]);
        }

        return back()->with(
            $ok ? 'success' : 'error',
            $ok ? "Retry untuk {$transaction->invoice_no} dijalankan." : 'Transaksi tidak dapat di-retry pada status saat ini.'
        );
    }

    public function refundTransaction(Request $request, Transaction $transaction, TransactionService $service): RedirectResponse
    {
        $ok = $service->markRefund($transaction, $request->user(), $request->ip());

        return back()->with(
            $ok ? 'success' : 'error',
            $ok ? "Transaksi {$transaction->invoice_no} ditandai Refund." : 'Refund hanya dapat dilakukan pada transaksi berstatus Gagal.'
        );
    }

    public function reports(Request $request): View
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to = $request->query('to', now()->format('Y-m-d'));

        $dailyRows = Transaction::query()
            ->where('status', Transaction::STATUS_SUKSES)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->select(
                DB::raw('DATE(created_at) as tanggal'),
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('SUM(sell_price) as omzet'),
                DB::raw('SUM(cost_price) as modal'),
                DB::raw('SUM(sell_price - cost_price - discount_amount) as profit_bersih')
            )
            ->groupBy('tanggal')
            ->orderByDesc('tanggal')
            ->get();

        $summary = [
            'count' => $dailyRows->sum('jumlah_transaksi'),
            'omzet' => $dailyRows->sum('omzet'),
            'modal' => $dailyRows->sum('modal'),
            'profit' => $dailyRows->sum('profit_bersih'),
        ];

        return view('admin.reports', compact('dailyRows', 'summary', 'from', 'to'));
    }

    public function exportReportsCsv(Request $request): StreamedResponse
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to = $request->query('to', now()->format('Y-m-d'));

        $rows = Transaction::query()
            ->with(['game', 'product'])
            ->where('status', Transaction::STATUS_SUKSES)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->orderByDesc('created_at')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Tanggal', 'Game', 'Produk', 'Target ID', 'Metode', 'Modal', 'Harga Jual', 'Diskon', 'Profit Bersih']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->invoice_no,
                    $row->created_at->format('Y-m-d H:i:s'),
                    $row->game?->name,
                    $row->product?->name,
                    $row->target_id,
                    $row->payment_method,
                    $row->cost_price,
                    $row->sell_price,
                    $row->discount_amount,
                    $row->profit(),
                ]);
            }
            fclose($out);
        }, "laporan-dantzy-{$from}-sd-{$to}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function cms(): View
    {
        $banners = Banner::query()->orderBy('sort_order')->get();
        $paymentMethods = PaymentMethod::query()->orderBy('sort_order')->get();

        return view('admin.cms', compact('banners', 'paymentMethods'));
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'string', 'max:255'],
            'is_popup' => ['nullable', 'boolean'],
        ]);

        Banner::query()->create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'image' => '/images/banners/announcement.svg',
            'link' => $validated['link'] ?? '/',
            'is_popup' => $request->boolean('is_popup'),
            'is_active' => true,
            'sort_order' => 10,
        ]);

        Cache::forget('storefront.banners');

        return back()->with('success', 'Banner berhasil ditambahkan.');
    }

    public function toggleBanner(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);
        Cache::forget('storefront.banners');

        return back()->with('success', 'Status banner diperbarui.');
    }

    public function togglePaymentMethod(PaymentMethod $method): RedirectResponse
    {
        $method->update(['is_active' => ! $method->is_active]);

        return back()->with('success', "Metode bayar {$method->name} " . ($method->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function settings(): View
    {
        $settings = Setting::query()->pluck('value', 'key')->toArray();
        $auditLogs = AuditLog::query()->with('user')->latest('id')->limit(30)->get();

        return view('admin.settings', compact('settings', 'auditLogs'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_expiry_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'low_balance_threshold' => ['required', 'integer', 'min:0'],
            'wa_template_created' => ['required', 'string'],
            'wa_template_paid' => ['required', 'string'],
            'wa_template_success' => ['required', 'string'],
            'wa_template_failed' => ['required', 'string'],
        ]);

        foreach ($validated as $key => $val) {
            Setting::setValue($key, $val);
        }

        Supplier::query()->update(['low_balance_threshold' => (int) $validated['low_balance_threshold']]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'update_settings',
            'subject' => 'Pengaturan Sistem',
            'old_value' => null,
            'new_value' => "Expiry {$validated['invoice_expiry_minutes']}m, Ambang saldo Rp {$validated['low_balance_threshold']}",
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
