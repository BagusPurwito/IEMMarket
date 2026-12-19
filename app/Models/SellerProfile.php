<?php

namespace App\Models;

use App\Models\Concerns\ResolvesStorageUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SellerProfile extends Model
{
    use HasFactory, ResolvesStorageUrl;

    protected $fillable = [
        'user_id',
        'store_name',
        'store_slug',
        'store_logo',
        'store_banner',
        'description',
        'origin_province_id',
        'origin_province_name',
        'origin_city_id',
        'origin_city_name',
        'origin_postal_code',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'pending_balance',
        'receivable_balance',
        'total_withdrawn',
        'rating_avg',
        'total_reviews',
        'total_sales',
        'is_verified',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'origin_province_id' => 'integer',
            'origin_city_id' => 'integer',
            'pending_balance' => 'integer',
            'receivable_balance' => 'integer',
            'total_withdrawn' => 'integer',
            'rating_avg' => 'decimal:2',
            'total_reviews' => 'integer',
            'total_sales' => 'integer',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function activeProducts(): HasMany
    {
        return $this->hasMany(Product::class)->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(SellerBalanceTransaction::class)->latest();
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class)->orderByDesc('last_message_at');
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    public function totalBalance(): int
    {
        return (int) $this->receivable_balance;
    }

    public function hasBankAccount(): bool
    {
        return filled($this->bank_name)
            && filled($this->bank_account_number)
            && filled($this->bank_account_holder);
    }

    public function getStoreLogoUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->store_logo);
    }

    public function getStoreBannerUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->store_banner);
    }
}
