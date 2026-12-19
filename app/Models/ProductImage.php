<?php

namespace App\Models;

use App\Models\Concerns\ResolvesStorageUrl;
use App\Services\ImageStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ProductImage extends Model
{
    use HasFactory, ResolvesStorageUrl;

    protected $fillable = [
        'product_id',
        'image_path',
        'is_primary',
        'sort_order',
        'dominant_rgb',
    ];

    protected static function booted(): void
    {
        static::deleted(function (ProductImage $image): void {
            $path = $image->image_path;
            DB::afterCommit(fn () => app(ImageStorageService::class)->delete($path));
        });
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'dominant_rgb' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    public function getUrlAttribute(): string
    {
        return $this->resolveStorageUrl($this->image_path) ?? '';
    }
}
