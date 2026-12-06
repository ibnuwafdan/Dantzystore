<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'game_id',
        'supplier_id',
        'name',
        'supplier_sku',
        'cost_price',
        'margin_percent',
        'sell_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'margin_percent' => 'float',
            'sell_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function calculateSellPrice(int $costPrice, float $marginPercent): int
    {
        $raw = $costPrice * (1 + ($marginPercent / 100));

        return (int) (ceil($raw / 100) * 100);
    }

    public function priceForUser(?User $user): int
    {
        $discountPct = $user?->tierDiscountPercent() ?? 0.0;
        if ($discountPct <= 0) {
            return $this->sell_price;
        }

        $discounted = (int) (ceil(($this->sell_price * (1 - $discountPct / 100)) / 100) * 100);

        return max($this->cost_price, $discounted);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
