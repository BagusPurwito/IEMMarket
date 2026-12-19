<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const TYPE_NEGO_OFFER = 'nego_offer';
    public const TYPE_NEGO_COUNTER = 'nego_counter';
    public const TYPE_NEGO_ACCEPTED = 'nego_accepted';
    public const TYPE_NEGO_REJECTED = 'nego_rejected';
    public const TYPE_CHAT_MESSAGE = 'chat_message';
    public const TYPE_PRODUCT_QUESTION = 'product_question';
    public const TYPE_PRODUCT_ANSWER = 'product_answer';
    public const TYPE_ORDER_STATUS = 'order_status';
    public const TYPE_BALANCE_RELEASED = 'balance_released';
    public const TYPE_WITHDRAWAL_STATUS = 'withdrawal_status';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'action_url',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
