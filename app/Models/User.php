<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'tier', 'balance'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function canAccessAdmin(): bool
    {
        return in_array($this->role, ['admin', 'operator'], true);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function balanceMutations(): HasMany
    {
        return $this->hasMany(BalanceMutation::class)->latest('id');
    }

    public function tierDiscountPercent(): float
    {
        return match ($this->tier) {
            'vip' => 4.0,
            'reseller' => 2.0,
            default => 0.0,
        };
    }

    public function tierLabel(): string
    {
        return match ($this->tier) {
            'vip' => 'VIP Member',
            'reseller' => 'Reseller',
            default => 'Public',
        };
    }
}
