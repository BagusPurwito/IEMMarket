<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const CONDITION_NEW = 'new';
    public const CONDITION_OPEN_BOX = 'open_box';
    public const CONDITION_USED = 'used';

    public const COMPLETENESS_FULLSET = 'fullset';
    public const COMPLETENESS_OPEN_BOX_PARTIAL = 'open_box_partial';
    public const COMPLETENESS_UNIT_ONLY = 'unit_only';

    protected $fillable = [
        'seller_profile_id',
        'category_id',
        'name',
        'slug',
        'brand',
        'sku',
        'short_description',
        'description',
        'price',
        'stock',
        'weight_grams',
        'condition',
        'completeness',
        'completeness_checklist',
        'warranty_info',
        'driver_type',
        'driver_configuration',
        'impedance_ohm',
        'sensitivity_db',
        'frequency_response',
        'connector_type',
        'termination_type',
        'sound_signature',
        'specs_extra',
        'is_negotiable',
        'min_negotiable_price',
        'max_nego_rounds',
        'last_nego_deal_price',
        'last_nego_deal_at',
        'nego_deals_count',
        'rating_avg',
        'reviews_count',
        'sold_count',
        'views_count',
        'dominant_color_hex',
        'visual_signature',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'weight_grams' => 'integer',
            'completeness_checklist' => 'array',
            'specs_extra' => 'array',
            'is_negotiable' => 'boolean',
            'min_negotiable_price' => 'integer',
            'max_nego_rounds' => 'integer',
            'last_nego_deal_price' => 'integer',
            'last_nego_deal_at' => 'datetime',
            'nego_deals_count' => 'integer',
            'rating_avg' => 'decimal:2',
            'reviews_count' => 'integer',
            'sold_count' => 'integer',
            'views_count' => 'integer',
            'visual_signature' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->where('is_primary', true)
            ->orderBy('sort_order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class)
            ->where('is_visible', true)
            ->latest();
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('sellerProfile', fn (Builder $q) => $q->where('is_active', true));
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }

    public function scopeNegotiable(Builder $query): Builder
    {
        return $query->where('is_negotiable', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInCategory(Builder $query, Category $category): Builder
    {
        return $query->whereIn('category_id', $category->descendantIds());
    }

    /**
     * Apply catalog search, category hierarchy, audio spec, condition, and price filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyCatalogFilters(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhere('driver_configuration', 'like', $like)
                    ->orWhere('sound_signature', 'like', $like);
            });
        }

        $categorySlug = trim((string) ($filters['category'] ?? ''));
        if ($categorySlug !== '') {
            $category = Category::query()->active()->where('slug', $categorySlug)->first();
            if ($category !== null) {
                $query->inCategory($category);
            } else {
                // Non-existent category slug should yield empty results rather than returning all products.
                $query->whereRaw('1 = 0');
            }
        }

        foreach (['condition', 'completeness', 'driver_type', 'connector_type', 'termination_type', 'brand'] as $column) {
            $value = trim((string) ($filters[$column] ?? ''));
            if ($value !== '') {
                $query->where($column, $value);
            }
        }

        if (! empty($filters['negotiable'])) {
            $query->where('is_negotiable', true);
        }

        if (! empty($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $query->where('price', '>=', max(0, (int) $filters['min_price']));
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $query->where('price', '<=', max(0, (int) $filters['max_price']));
        }

        return $query;
    }

    public function scopeSortCatalog(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'newest' => $query->latest('id'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count')->orderByDesc('sold_count'),
            'popular' => $query->orderByDesc('sold_count')->orderByDesc('views_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sold_count')->latest('id'),
        };
    }

    /**
     * Normalized card payload shared across SSR views, Vue catalog JSON, and Visual Search.
     *
     * @return array<string, mixed>
     */
    public function toCatalogCardArray(?float $similarityPercent = null): array
    {
        $payload = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brand' => $this->brand,
            'price' => (int) $this->price,
            'stock' => (int) $this->stock,
            'condition' => $this->condition,
            'completeness' => $this->completeness,
            'driver_type' => $this->driver_type,
            'driver_configuration' => $this->driver_configuration,
            'impedance_ohm' => $this->impedance_ohm,
            'connector_type' => $this->connector_type,
            'termination_type' => $this->termination_type,
            'sound_signature' => $this->sound_signature,
            'is_negotiable' => (bool) $this->is_negotiable,
            'last_nego_deal_price' => $this->last_nego_deal_price ? (int) $this->last_nego_deal_price : null,
            'nego_deals_count' => (int) $this->nego_deals_count,
            'rating_avg' => round((float) $this->rating_avg, 2),
            'reviews_count' => (int) $this->reviews_count,
            'sold_count' => (int) $this->sold_count,
            'image_url' => $this->primaryImage?->url,
            'category' => $this->category ? [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'seller' => $this->sellerProfile ? [
                'store_name' => $this->sellerProfile->store_name,
                'store_slug' => $this->sellerProfile->store_slug,
                'origin_city_name' => $this->sellerProfile->origin_city_name,
                'is_verified' => (bool) $this->sellerProfile->is_verified,
            ] : null,
            'url' => route('products.show', $this->slug),
            'store_url' => $this->sellerProfile ? route('stores.show', $this->sellerProfile->store_slug) : null,
        ];

        if ($similarityPercent !== null) {
            $payload['similarity_percent'] = round($similarityPercent, 1);
        }

        return $payload;
    }

    public function isNegotiationAllowed(): bool
    {
        return $this->is_active
            && $this->stock > 0
            && $this->is_negotiable;
    }

    /**
     * Resolve effective server-side pricing for a buyer:
     * valid 24-hour locked negotiation deals take priority over normal listing price.
     *
     * @return array{price: int, original_price: int, pricing_type: string, negotiation: ?Negotiation}
     */
    public function effectivePriceFor(?User $user = null): array
    {
        if ($user !== null) {
            $acceptedNegotiation = $this->negotiations()
                ->where('buyer_id', $user->id)
                ->where('status', Negotiation::STATUS_ACCEPTED)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('accepted_at')
                ->first();

            if ($acceptedNegotiation !== null && $acceptedNegotiation->isLockValid($this)) {
                return [
                    'price' => (int) $acceptedNegotiation->locked_price,
                    'original_price' => (int) $this->price,
                    'pricing_type' => OrderItem::PRICING_NEGOTIATED,
                    'negotiation' => $acceptedNegotiation,
                ];
            }
        }

        return [
            'price' => (int) $this->price,
            'original_price' => (int) $this->price,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'negotiation' => null,
        ];
    }

    public function getMinimumAllowedOffer(): int
    {
        if ($this->min_negotiable_price && $this->min_negotiable_price > 0) {
            return (int) $this->min_negotiable_price;
        }

        // Default Offer Guard floor: 70% of listing price when seller did not set an explicit floor.
        return (int) floor($this->price * 0.70);
    }
}
