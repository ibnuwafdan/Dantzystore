<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'quota',
        'used_count',
        'is_active',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'is_active' => 'boolean',
            'ends_at' => 'datetime',
        ];
    }

    public function isAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->used_count >= $this->quota) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(int $sellPrice): int
    {
        if ($this->discount_type === 'percent') {
            return (int) min($sellPrice, floor($sellPrice * ($this->discount_value / 100)));
        }

        return min($sellPrice, $this->discount_value);
    }
}
