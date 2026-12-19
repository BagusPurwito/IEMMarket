<?php

namespace App\Models;

use App\Models\Concerns\ResolvesStorageUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory, ResolvesStorageUrl;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAID = 'paid';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DISPUTED = 'disputed';
    public const CANCELLATION_REASON_PAYMENT_REJECTED = 'payment_rejected';

    /**
     * Supported escrow payment channels stored directly on orders without an extra table.
     *
     * @var array<string, array{name: string, category: string, fee: int, va_prefix: string}>
     */
    public const PAYMENT_METHODS = [
        'bca_va' => ['name' => 'BCA Virtual Account', 'category' => 'virtual_account', 'fee' => 2500, 'va_prefix' => '390108'],
        'mandiri_va' => ['name' => 'Mandiri Virtual Account', 'category' => 'virtual_account', 'fee' => 2500, 'va_prefix' => '895080'],
        'bni_va' => ['name' => 'BNI Virtual Account', 'category' => 'virtual_account', 'fee' => 2500, 'va_prefix' => '880808'],
        'qris' => ['name' => 'QRIS (Semua Bank & E-Wallet)', 'category' => 'ewallet', 'fee' => 1500, 'va_prefix' => 'QRIS'],
        'gopay' => ['name' => 'GoPay', 'category' => 'ewallet', 'fee' => 2000, 'va_prefix' => 'GOPAY'],
        'bank_transfer' => ['name' => 'Transfer Bank Manual (BCA)', 'category' => 'bank_transfer', 'fee' => 0, 'va_prefix' => '5218890123'],
    ];

    protected $fillable = [
        'order_number',
        'checkout_group_code',
        'idempotency_key',
        'buyer_id',
        'seller_profile_id',
        'voucher_id',
        'voucher_code',
        'payment_method_code',
        'payment_method_name',
        'payment_virtual_account',
        'payment_proof_path',
        'payment_proof_submitted_at',
        'shipping_recipient_name',
        'shipping_recipient_phone',
        'shipping_province_name',
        'shipping_city_id',
        'shipping_city_name',
        'shipping_district',
        'shipping_postal_code',
        'shipping_full_address',
        'courier_code',
        'courier_name',
        'courier_service',
        'shipping_etd',
        'total_weight_grams',
        'tracking_number',
        'subtotal',
        'shipping_cost',
        'voucher_discount',
        'service_fee',
        'grand_total',
        'seller_payout_amount',
        'status',
        'payment_due_at',
        'paid_at',
        'processed_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
        'disputed_at',
        'dispute_reason',
        'dispute_evidence_path',
        'buyer_notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_city_id' => 'integer',
            'total_weight_grams' => 'integer',
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'voucher_discount' => 'integer',
            'service_fee' => 'integer',
            'grand_total' => 'integer',
            'seller_payout_amount' => 'integer',
            'payment_due_at' => 'datetime',
            'payment_proof_submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'processed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'disputed_at' => 'datetime',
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

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(SellerBalanceTransaction::class);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeExpiredUnpaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING_PAYMENT)
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<=', now())
            ->whereNull('payment_proof_path');
    }

    public function canBeCancelledByBuyer(): bool
    {
        return $this->status === self::STATUS_PENDING_PAYMENT
            && blank($this->payment_proof_path);
    }

    public function canBeCompletedByBuyer(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }

    public function canBeDisputedByBuyer(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }

    public function isCancelledForInvalidPaymentProof(): bool
    {
        if ($this->status !== self::STATUS_CANCELLED) {
            return false;
        }

        return in_array(trim((string) $this->cancellation_reason), [
            self::CANCELLATION_REASON_PAYMENT_REJECTED,
            __('shop.orders.payment_rejection_reason', [], 'id'),
            __('shop.orders.payment_rejection_reason', [], 'en'),
        ], true);
    }

    public function paymentRejectionNote(): ?string
    {
        if (! $this->isCancelledForInvalidPaymentProof()) {
            return null;
        }

        $reason = trim((string) $this->cancellation_reason);
        if ($reason === self::CANCELLATION_REASON_PAYMENT_REJECTED
            || in_array($reason, [
                __('shop.orders.payment_rejection_reason', [], 'id'),
                __('shop.orders.payment_rejection_reason', [], 'en'),
            ], true)) {
            return __('shop.orders.payment_rejection_reason');
        }

        return $reason !== '' ? $reason : null;
    }

    public function getDisputeEvidenceUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->dispute_evidence_path);
    }

    public function getDisplayStatusLabelAttribute(): string
    {
        $status = $this->status === self::STATUS_PENDING_PAYMENT && $this->payment_proof_path
            ? 'payment_verification'
            : $this->status;

        return __('shop.orders.status.' . $status);
    }
}
