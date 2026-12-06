<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('member')->after('password'); // admin, operator, member
            $table->string('tier')->default('public')->after('role'); // public, reseller, vip
            $table->unsignedBigInteger('balance')->default(0)->after('tier');
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('publisher')->nullable();
            $table->string('category')->default('Populer');
            $table->string('image')->nullable();
            $table->string('input_fields')->default('id_only'); // id_only, id_zone
            $table->json('input_config')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver')->default('sandbox');
            $table->unsignedBigInteger('balance')->default(0);
            $table->unsignedBigInteger('low_balance_threshold')->default(500000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('supplier_sku')->nullable();
            $table->unsignedBigInteger('cost_price');
            $table->decimal('margin_percent', 5, 2)->default(5.00);
            $table->unsignedBigInteger('sell_price');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('group')->default('qris'); // qris, va, ewallet, minimarket
            $table->unsignedBigInteger('fee_flat')->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_id');
            $table->string('target_zone')->nullable();
            $table->string('nickname')->nullable();
            $table->string('buyer_whatsapp');
            $table->unsignedBigInteger('cost_price');
            $table->unsignedBigInteger('sell_price');
            $table->unsignedBigInteger('payment_fee')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->string('promo_code')->nullable();
            $table->unsignedBigInteger('total');
            $table->string('status')->default('Pending')->index(); // Pending, Dibayar, Diproses, Sukses, Gagal, Kedaluwarsa, Refund
            $table->string('payment_method');
            $table->string('payment_ref')->nullable();
            $table->string('supplier_ref')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_key')->unique();
            $table->string('source')->default('payment'); // payment, supplier
            $table->json('payload');
            $table->boolean('signature_valid')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->string('status_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->json('request')->nullable();
            $table->json('response')->nullable();
            $table->integer('http_status')->nullable();
            $table->integer('attempt')->default(1);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient');
            $table->string('event_type');
            $table->text('message');
            $table->string('driver')->default('log');
            $table->string('status')->default('sent');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_popup')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('discount_type')->default('flat'); // flat, percent
            $table->unsignedBigInteger('discount_value');
            $table->integer('quota')->default(100);
            $table->integer('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('reviewer_name');
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('promos');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('whatsapp_logs');
        Schema::dropIfExists('supplier_logs');
        Schema::dropIfExists('payment_callbacks');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('games');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'tier', 'balance']);
        });
    }
};
