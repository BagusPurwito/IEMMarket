<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    public const TYPE_FIXED = 'fixed';
    public const TYPE_PERCENTAGE = 'percentage';

    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_purchase_amount',
        'quota',
        'used_count',
        'max_uses_per_user',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'max_discount_amount' => 'integer',
            'min_purchase_amount' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'max_uses_per_user' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->whereColumn('used_count', '<', 'quota')
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now));
    }

    public function isValidForAmount(int $amount, ?User $user = null): bool
    {
        if (! $this->is_active || $this->used_count >= $this->quota) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        if ($amount < $this->min_purchase_amount) {
            return false;
        }

        if ($user !== null && $this->max_uses_per_user > 0) {
            $usedByUser = (int) (Order::query()
                ->where('buyer_id', $user->id)
                ->where('voucher_id', $this->id)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->selectRaw('COUNT(DISTINCT COALESCE(checkout_group_code, order_number)) as uses_count')
                ->value('uses_count') ?? 0);

            if ($usedByUser >= $this->max_uses_per_user) {
                return false;
            }
        }

        return true;
    }

    public function calculateDiscount(int $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }

        if ($this->discount_type === self::TYPE_PERCENTAGE) {
            $discount = (int) floor(($amount * $this->discount_value) / 100);
            if ($this->max_discount_amount !== null && $this->max_discount_amount > 0) {
                $discount = min($discount, (int) $this->max_discount_amount);
            }

            return min($amount, $discount);
        }

        return min($amount, (int) $this->discount_value);
    }
}
