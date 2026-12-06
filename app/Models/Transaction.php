<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_DIBAYAR = 'Dibayar';
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SUKSES = 'Sukses';
    public const STATUS_GAGAL = 'Gagal';
    public const STATUS_KEDALUWARSA = 'Kedaluwarsa';
    public const STATUS_REFUND = 'Refund';

    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DIBAYAR,
        self::STATUS_DIPROSES,
        self::STATUS_SUKSES,
        self::STATUS_GAGAL,
        self::STATUS_KEDALUWARSA,
        self::STATUS_REFUND,
    ];

    protected $fillable = [
        'invoice_no',
        'user_id',
        'game_id',
        'product_id',
        'supplier_id',
        'target_id',
        'target_zone',
        'nickname',
        'buyer_whatsapp',
        'cost_price',
        'sell_price',
        'payment_fee',
        'discount_amount',
        'promo_code',
        'total',
        'status',
        'payment_method',
        'payment_ref',
        'supplier_ref',
        'expired_at',
        'paid_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'sell_price' => 'integer',
            'payment_fee' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
            'expired_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function generateInvoiceNo(): string
    {
        return 'INV' . now()->format('Ymd') . strtoupper(Str::random(6));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function callbacks(): HasMany
    {
        return $this->hasMany(PaymentCallback::class);
    }

    public function supplierLogs(): HasMany
    {
        return $this->hasMany(SupplierLog::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappLog::class);
    }

    public function profit(): int
    {
        return max(0, $this->sell_price - $this->cost_price - $this->discount_amount);
    }
}
