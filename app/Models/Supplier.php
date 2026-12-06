<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'driver',
        'balance',
        'low_balance_threshold',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'low_balance_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function isLowBalance(): bool
    {
        return $this->balance < $this->low_balance_threshold;
    }
}
