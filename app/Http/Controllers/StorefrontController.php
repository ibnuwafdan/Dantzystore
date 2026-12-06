<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\SupplierGatewayInterface;
use App\Models\Banner;
use App\Models\Game;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Review;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $banners = Banner::hydrate(Cache::remember('storefront.banners', 60, fn () => Banner::query()
            ->where('is_active', true)
            ->where('is_popup', false)
            ->orderBy('sort_order')
            ->get()
            ->toArray()
        ));

        $popupBanner = Banner::query()
            ->where('is_active', true)
            ->where('is_popup', true)
            ->latest('id')
            ->first();

        $popularGames = Game::hydrate(Cache::remember('storefront.popular_games', 60, fn () => Game::query()
            ->where('is_active', true)
            ->where('is_popular', true)
            ->orderBy('sort_order')
            ->get()
            ->toArray()
        ));

        $gamesQuery = Game::query()->where('is_active', true)->orderBy('sort_order');
        if ($search !== '') {
            $gamesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%");
            });
        }
        if ($category !== '' && $category !== 'Semua') {
            $gamesQuery->where('category', $category);
        }

        $games = $gamesQuery->get();
        $categories = ['Semua', 'MOBA', 'Battle Royale', 'RPG', 'FPS', 'Voucher'];

        return view('storefront.index', compact(
            'banners',
            'popupBanner',
            'popularGames',
            'games',
            'categories',
            'search',
            'category'
        ));
    }

    public function showGame(Request $request, string $slug): View
    {
        $game = Game::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['activeProducts'])
            ->firstOrFail();

        $user = $request->user();
        $paymentMethods = PaymentMethod::query()
            ->where('is_active', true)
            ->when(! $user, fn ($q) => $q->where('code', '!=', 'SALDO'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group');

        return view('storefront.game', compact('game', 'paymentMethods', 'user'));
    }

    public function checkNickname(Request $request, SupplierGatewayInterface $supplierGateway): JsonResponse
    {
        $validated = $request->validate([
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'target_id' => ['required', 'string', 'max:64'],
            'target_zone' => ['nullable', 'string', 'max:32'],
        ]);

        /** @var Game $game */
        $game = Game::query()->findOrFail($validated['game_id']);
        $result = $supplierGateway->checkNickname(
            $game,
            $validated['target_id'],
            $validated['target_zone'] ?? null
        );

        return response()->json($result);
    }

    public function validatePromo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        /** @var Product $product */
        $product = Product::query()->findOrFail($validated['product_id']);
        $promo = Promo::query()->where('code', strtoupper(trim($validated['code'])))->first();

        if (! $promo || ! $promo->isAvailable()) {
            return response()->json([
                'valid' => false,
                'discount' => 0,
                'message' => 'Kode promo tidak ditemukan atau sudah habis.',
            ]);
        }

        $discount = $promo->calculateDiscount($product->priceForUser($request->user()));

        return response()->json([
            'valid' => true,
            'code' => $promo->code,
            'discount' => $discount,
            'message' => 'Promo ' . $promo->code . ' diterapkan (-Rp ' . number_format($discount, 0, ',', '.') . ').',
        ]);
    }

    public function checkout(
        Request $request,
        TransactionService $transactionService,
        SupplierGatewayInterface $supplierGateway
    ): RedirectResponse {
        $validated = $request->validate([
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'target_id' => ['required', 'string', 'max:64'],
            'target_zone' => ['nullable', 'string', 'max:32'],
            'buyer_whatsapp' => ['required', 'regex:/^(08|628|\+628)[0-9]{7,13}$/'],
            'payment_method' => ['required', 'string', 'exists:payment_methods,code'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ], [
            'buyer_whatsapp.regex' => 'Format nomor WhatsApp tidak valid. Gunakan awalan 08 atau 628.',
        ]);

        /** @var Game $game */
        $game = Game::query()->findOrFail($validated['game_id']);
        $nickCheck = $supplierGateway->checkNickname(
            $game,
            $validated['target_id'],
            $validated['target_zone'] ?? null
        );

        if (! $nickCheck['valid']) {
            return back()
                ->withInput()
                ->withErrors(['target_id' => $nickCheck['message'] ?? 'ID akun tidak valid.']);
        }

        $validated['nickname'] = $nickCheck['nickname'];

        $transaction = $transactionService->createTransaction($validated, $request->user());
        if ($transaction->status === Transaction::STATUS_DIBAYAR) {
            Artisan::call('queue:work', ['--stop-when-empty' => true]);
        }

        return redirect()->route('invoice.show', ['invoiceNo' => $transaction->invoice_no]);
    }

    public function confirmPayment(
        string $invoiceNo,
        Request $request,
        PaymentGatewayInterface $paymentGateway,
        TransactionService $transactionService
    ): RedirectResponse {
        $transaction = Transaction::query()->where('invoice_no', $invoiceNo)->firstOrFail();

        if ($transaction->status !== Transaction::STATUS_PENDING) {
            return back();
        }

        $eventKey = 'PAY-' . $transaction->invoice_no . '-' . strtoupper(Str::random(6));
        $signature = $paymentGateway->signCallback($transaction->invoice_no, $eventKey, 'PAID');

        $transactionService->handlePaymentCallback(
            ['invoice_no' => $transaction->invoice_no, 'event_key' => $eventKey, 'status' => 'PAID'],
            $signature,
            $request->ip()
        );

        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        return redirect()
            ->route('invoice.show', $transaction->invoice_no)
            ->with('success', 'Pembayaran terverifikasi! Pesanan Anda telah diproses otomatis.');
    }

    public function showInvoice(string $invoiceNo, PaymentGatewayInterface $paymentGateway): View
    {
        $transaction = Transaction::query()
            ->where('invoice_no', $invoiceNo)
            ->with(['game', 'product', 'whatsappLogs'])
            ->firstOrFail();

        $instructions = $paymentGateway->createInvoice($transaction)['instructions'];

        return view('storefront.invoice', compact('transaction', 'instructions'));
    }

    public function invoiceStatus(string $invoiceNo): JsonResponse
    {
        $transaction = Transaction::query()
            ->where('invoice_no', $invoiceNo)
            ->firstOrFail();

        return response()->json([
            'invoice_no' => $transaction->invoice_no,
            'status' => $transaction->status,
            'paid_at' => $transaction->paid_at?->toIso8601String(),
            'completed_at' => $transaction->completed_at?->toIso8601String(),
            'expired_at' => $transaction->expired_at?->toIso8601String(),
            'supplier_ref' => $transaction->supplier_ref,
        ]);
    }

    public function checkTransaction(Request $request): View
    {
        $invoiceNo = strtoupper(trim((string) $request->query('invoice', '')));
        $transaction = null;

        if ($invoiceNo !== '') {
            $transaction = Transaction::query()
                ->where('invoice_no', $invoiceNo)
                ->with(['game', 'product'])
                ->first();
        }

        $recentTransactions = Transaction::query()
            ->with(['game', 'product'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('storefront.check-transaction', compact('invoiceNo', 'transaction', 'recentTransactions'));
    }

    public function leaderboard(): View
    {
        $topBuyers = Transaction::query()
            ->where('status', Transaction::STATUS_SUKSES)
            ->select(
                'nickname',
                'target_id',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total) as total_spent')
            )
            ->groupBy('nickname', 'target_id')
            ->orderByDesc('total_spent')
            ->limit(10)
            ->get();

        $topGames = Transaction::query()
            ->where('status', Transaction::STATUS_SUKSES)
            ->select('game_id', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total) as total_spent'))
            ->with('game')
            ->groupBy('game_id')
            ->orderByDesc('total_orders')
            ->limit(6)
            ->get();

        return view('storefront.leaderboard', compact('topBuyers', 'topGames'));
    }

    public function calculator(): View
    {
        $games = Game::query()
            ->where('is_active', true)
            ->with(['activeProducts'])
            ->orderBy('sort_order')
            ->get();

        $paymentMethods = PaymentMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('storefront.calculator', compact('games', 'paymentMethods'));
    }

    public function reviews(): View
    {
        $reviews = Review::query()
            ->where('is_published', true)
            ->with('game')
            ->latest('id')
            ->paginate(12);

        $games = Game::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('storefront.reviews', compact('reviews', 'games'));
    }

    public function storeReview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_no' => ['required', 'string', 'exists:transactions,invoice_no'],
            'reviewer_name' => ['required', 'string', 'max:60'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $transaction = Transaction::query()
            ->where('invoice_no', $validated['invoice_no'])
            ->firstOrFail();

        if ($transaction->status !== Transaction::STATUS_SUKSES) {
            return back()->withErrors(['invoice_no' => 'Ulasan hanya dapat dikirim untuk transaksi berstatus Sukses.']);
        }

        Review::query()->create([
            'transaction_id' => $transaction->id,
            'game_id' => $transaction->game_id,
            'reviewer_name' => $validated['reviewer_name'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'is_published' => true,
        ]);

        return redirect()->route('reviews')->with('success', 'Terima kasih! Ulasan Anda telah dipublikasikan.');
    }

    public function infoPage(string $page): View
    {
        abort_unless(in_array($page, ['kontak', 'syarat-ketentuan', 'kebijakan-privasi'], true), 404);

        return view('storefront.info', ['page' => $page]);
    }
}
