<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Negotiation extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_COUNTERED = 'countered';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    public const LOCK_DURATION_HOURS = 24;
    public const MAX_ROUNDS = 3;
    public const MAX_PRICE_DRIFT_RATIO = 0.15;

    protected $fillable = [
        'product_id',
        'buyer_id',
        'seller_profile_id',
        'conversation_id',
        'initial_product_price',
        'buyer_offer_price',
        'seller_counter_price',
        'locked_price',
        'quantity',
        'round_count',
        'max_rounds',
        'last_actor',
        'status',
        'buyer_note',
        'seller_note',
        'accepted_at',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'initial_product_price' => 'integer',
            'buyer_offer_price' => 'integer',
            'seller_counter_price' => 'integer',
            'locked_price' => 'integer',
            'quantity' => 'integer',
            'round_count' => 'integer',
            'max_rounds' => 'integer',
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeActiveLock(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACCEPTED)
            ->whereNull('used_at')
            ->where('expires_at', '>', now());
    }

    public function scopeExpiredLocks(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_COUNTERED, self::STATUS_ACCEPTED])
            ->whereNull('used_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    public function hasSignificantPriceChange(?Product $product = null): bool
    {
        $product ??= $this->product;
        if (! $product || $this->initial_product_price <= 0) {
            return true;
        }

        $drift = abs($product->price - $this->initial_product_price) / $this->initial_product_price;

        return $drift > self::MAX_PRICE_DRIFT_RATIO;
    }

    public function isLockValid(?Product $product = null): bool
    {
        if ($this->status !== self::STATUS_ACCEPTED || ! $this->locked_price || $this->used_at !== null) {
            return false;
        }

        if ($this->expires_at === null || $this->expires_at->isPast()) {
            return false;
        }

        $product ??= $this->product;
        if (! $product || ! $product->is_active || $product->stock < max(1, (int) $this->quantity)) {
            return false;
        }

        return ! $this->hasSignificantPriceChange($product);
    }

    public function canAdvanceRound(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_COUNTERED], true)
            && $this->round_count < $this->roundLimit();
    }

    public function roundLimit(): int
    {
        return min(self::MAX_ROUNDS, max(1, (int) $this->max_rounds));
    }
}
