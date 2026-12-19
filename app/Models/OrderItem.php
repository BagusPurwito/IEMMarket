<?php

namespace App\Models;

use App\Models\Concerns\ResolvesStorageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasFactory, ResolvesStorageUrl;

    public const PRICING_NORMAL = 'normal';
    public const PRICING_NEGOTIATED = 'negotiated';

    protected $fillable = [
        'order_id',
        'product_id',
        'negotiation_id',
        'product_name',
        'product_brand',
        'product_image',
        'product_specs_snapshot',
        'pricing_type',
        'unit_price',
        'original_unit_price',
        'quantity',
        'weight_grams',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'product_specs_snapshot' => 'array',
            'unit_price' => 'integer',
            'original_unit_price' => 'integer',
            'quantity' => 'integer',
            'weight_grams' => 'integer',
            'line_total' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function getProductImageUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->product_image);
    }
}
