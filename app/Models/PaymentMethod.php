<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'group',
        'fee_flat',
        'fee_percent',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'fee_flat' => 'integer',
            'fee_percent' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function calculateFee(int $amount): int
    {
        $percentFee = (int) ceil($amount * ($this->fee_percent / 100));

        return $this->fee_flat + $percentFee;
    }
}
