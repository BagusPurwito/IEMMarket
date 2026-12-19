<?php

namespace App\Models;

use App\Models\Concerns\ResolvesStorageUrl;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\RoutesNotifications;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, ResolvesStorageUrl, RoutesNotifications;

    protected $fillable = [
        'name',
        'username',
        'email',
        'email_verified_at',
        'password',
        'provider',
        'provider_id',
        'avatar',
        'phone',
        'audio_preferences',
        'locale',
        'is_seller',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'audio_preferences' => 'array',
            'is_seller' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class)->orderByDesc('is_default')->latest();
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(UserAddress::class)->where('is_default', true);
    }

    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function wishlistProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class)->latestOfMany();
    }

    public function buyerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id')->latest();
    }

    public function buyerNegotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class, 'buyer_id')->latest();
    }

    public function buyerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'buyer_id')->orderByDesc('last_message_at');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function productQuestions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class)->latest();
    }

    public function answeredQuestions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class, 'answered_by')->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(Notification::class)->whereNull('read_at')->latest();
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isSeller(): bool
    {
        return $this->is_seller
            && $this->sellerProfile !== null
            && $this->sellerProfile->is_active;
    }

    public function isPaymentReviewer(): bool
    {
        $reviewerIds = config('payments.reviewer_user_ids', []);

        return $this->is_active
            && is_array($reviewerIds)
            && in_array((int) $this->getKey(), $reviewerIds, true);
    }

    public function hasWishlisted(int $productId): bool
    {
        if ($this->relationLoaded('wishlists')) {
            return $this->wishlists->contains('product_id', $productId);
        }

        return $this->wishlists()->where('product_id', $productId)->exists();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->avatar);
    }
}
