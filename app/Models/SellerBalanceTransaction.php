<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerBalanceTransaction extends Model
{
    use HasFactory;

    public const TYPE_PENDING_IN = 'pending_in';
    public const TYPE_PENDING_RELEASE = 'pending_release';
    public const TYPE_ORDER_COMPLETED = 'order_completed';
    public const TYPE_WITHDRAWAL = 'withdrawal';
    public const TYPE_REFUND_CANCEL = 'refund_cancel';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public const DIRECTION_CREDIT = 'credit';
    public const DIRECTION_DEBIT = 'debit';

    public const BUCKET_PENDING = 'pending';
    public const BUCKET_RECEIVABLE = 'receivable';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'seller_profile_id',
        'order_id',
        'reference_code',
        'type',
        'direction',
        'bucket',
        'amount',
        'balance_before',
        'balance_after',
        'status',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'description',
        'notes',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeBucket(Builder $query, string $bucket): Builder
    {
        return $query->where('bucket', $bucket);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeWithdrawals(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_WITHDRAWAL);
    }
}
