<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\SupplierGatewayInterface;
use App\Contracts\WhatsappGatewayInterface;
use App\Services\Gateways\LogWhatsappGateway;
use App\Services\Gateways\SandboxPaymentGateway;
use App\Services\Gateways\SandboxSupplierGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SupplierGatewayInterface::class, SandboxSupplierGateway::class);
        $this->app->bind(PaymentGatewayInterface::class, SandboxPaymentGateway::class);
        $this->app->bind(WhatsappGatewayInterface::class, LogWhatsappGateway::class);
    }

    public function boot(): void
    {
        RateLimiter::for('nickname-check', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('create-transaction', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip() . '|' . strtolower((string) $request->input('email')));
        });
    }
}
