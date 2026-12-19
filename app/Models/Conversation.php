<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $attributes = [
        'buyer_unread_count' => 0,
        'seller_unread_count' => 0,
    ];

    protected $fillable = [
        'buyer_id',
        'seller_profile_id',
        'product_id',
        'last_message_at',
        'buyer_unread_count',
        'seller_unread_count',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'buyer_unread_count' => 'integer',
            'seller_unread_count' => 'integer',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class)->latest();
    }

    public function involvesUser(User $user): bool
    {
        if ((int) $this->buyer_id === (int) $user->id) {
            return true;
        }

        return $user->sellerProfile !== null
            && (int) $this->seller_profile_id === (int) $user->sellerProfile->id;
    }
}
