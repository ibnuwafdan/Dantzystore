<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CallbackController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Public Storefront Routes
Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/game/{slug}', [StorefrontController::class, 'showGame'])->name('game.show');
Route::post('/checkout', [StorefrontController::class, 'checkout'])
    ->middleware('throttle:create-transaction')
    ->name('checkout');
Route::get('/invoice/{invoiceNo}', [StorefrontController::class, 'showInvoice'])->name('invoice.show');
Route::post('/invoice/{invoiceNo}/confirm', [StorefrontController::class, 'confirmPayment'])->name('invoice.confirm');
Route::get('/cek-transaksi', [StorefrontController::class, 'checkTransaction'])->name('check-transaction');
Route::get('/leaderboard', [StorefrontController::class, 'leaderboard'])->name('leaderboard');
Route::get('/kalkulator', [StorefrontController::class, 'calculator'])->name('calculator');
Route::get('/ulasan', [StorefrontController::class, 'reviews'])->name('reviews');
Route::post('/ulasan', [StorefrontController::class, 'storeReview'])->name('reviews.store');

Route::get('/kontak', fn () => app(StorefrontController::class)->infoPage('kontak'))->name('info.kontak');
Route::get('/syarat-ketentuan', fn () => app(StorefrontController::class)->infoPage('syarat-ketentuan'))->name('info.terms');
Route::get('/kebijakan-privasi', fn () => app(StorefrontController::class)->infoPage('kebijakan-privasi'))->name('info.privacy');

// Member / Buyer Mode Routes
Route::get('/masuk', [MemberAuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [MemberAuthController::class, 'login'])->name('login.post');
Route::get('/daftar', [MemberAuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [MemberAuthController::class, 'register'])->name('register.post');
Route::post('/keluar', [MemberAuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->prefix('akun')->name('member.')->group(function () {
    Route::get('/', [MemberController::class, 'dashboard'])->name('dashboard');
    Route::get('/deposit', [MemberController::class, 'showDeposit'])->name('deposit');
    Route::post('/deposit', [MemberController::class, 'storeDeposit'])->name('deposit.store');
});

// Storefront AJAX / API Endpoints
Route::post('/api/check-nickname', [StorefrontController::class, 'checkNickname'])
    ->middleware('throttle:nickname-check')
    ->name('api.check-nickname');
Route::post('/api/check-promo', [StorefrontController::class, 'validatePromo'])->name('api.check-promo');
Route::get('/api/invoice/{invoiceNo}/status', [StorefrontController::class, 'invoiceStatus'])->name('api.invoice.status');

// External Payment Gateway Callback (CSRF excluded in bootstrap/app.php)
Route::post('/api/callbacks/payment', [CallbackController::class, 'payment'])->name('api.callbacks.payment');

// Internal Demo Simulator (active only when APP_MODE=demo and authenticated as admin/operator)
Route::middleware(['demo', 'admin'])->prefix('simulator')->name('simulator.')->group(function () {
    Route::get('/', [SimulatorController::class, 'index'])->name('index');
    Route::post('/trigger', [SimulatorController::class, 'trigger'])->name('trigger');
});

// Admin Authentication & Dashboard
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:admin-login')
        ->name('login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/products', [AdminDashboardController::class, 'products'])->name('products');
        Route::patch('/products/{product}', [AdminDashboardController::class, 'updateProduct'])->name('products.update');
        Route::post('/products/bulk-margin', [AdminDashboardController::class, 'bulkMargin'])->name('products.bulk-margin');
        Route::post('/products/sync-supplier', [AdminDashboardController::class, 'syncSupplier'])->name('products.sync');

        Route::get('/transactions', [AdminDashboardController::class, 'transactions'])->name('transactions');
        Route::get('/transactions/{transaction}', [AdminDashboardController::class, 'showTransaction'])->name('transactions.show');
        Route::post('/transactions/{transaction}/retry', [AdminDashboardController::class, 'retryTransaction'])->name('transactions.retry');
        Route::post('/transactions/{transaction}/refund', [AdminDashboardController::class, 'refundTransaction'])->name('transactions.refund');

        Route::get('/reports', [AdminDashboardController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [AdminDashboardController::class, 'exportReportsCsv'])->name('reports.export');

        Route::get('/cms', [AdminDashboardController::class, 'cms'])->name('cms');
        Route::post('/cms/banners', [AdminDashboardController::class, 'storeBanner'])->name('cms.banners.store');
        Route::post('/cms/banners/{banner}/toggle', [AdminDashboardController::class, 'toggleBanner'])->name('cms.banners.toggle');
        Route::post('/cms/payment-methods/{method}/toggle', [AdminDashboardController::class, 'togglePaymentMethod'])->name('cms.payment-methods.toggle');

        Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
    });
});
