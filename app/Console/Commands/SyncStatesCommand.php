<?php

namespace App\Console\Commands;

use App\Models\Negotiation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductImage;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\ImageStorageService;
use App\Services\OrderLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SyncStatesCommand extends Command
{
    protected $signature = 'iemmarket:sync-states';

    protected $description = 'Batalkan pesanan kedaluwarsa, hanguskan nego, dan bersihkan gambar yatim.';

    public function handle(OrderLifecycleService $lifecycle, ImageStorageService $images): int
    {
        Order::query()->expiredUnpaid()->orderBy('id')->chunkById(100, function ($orders) use ($lifecycle): void {
            foreach ($orders as $order) {
                $cancelled = $lifecycle->cancelOrder($order, __('shop.orders.payment_timeout_cancelled'), null, true);
                if ($cancelled->status === Order::STATUS_CANCELLED
                    && $cancelled->cancellation_reason === __('shop.orders.payment_timeout_cancelled')) {
                    $this->line("Pesanan {$order->order_number} dibatalkan karena kedaluwarsa.");
                }
            }
        });

        Negotiation::query()
            ->whereIn('status', [Negotiation::STATUS_PENDING, Negotiation::STATUS_COUNTERED, Negotiation::STATUS_ACCEPTED])
            ->whereNull('used_at')
            ->where(function ($query): void {
                $query->where('expires_at', '<=', now())
                    ->orWhereHas('product', function ($product): void {
                        $product->where('is_active', false)
                            ->orWhereColumn('products.stock', '<', 'negotiations.quantity')
                            ->orWhereRaw('negotiations.initial_product_price > 0 AND ABS(products.price - negotiations.initial_product_price) / negotiations.initial_product_price > ?', [Negotiation::MAX_PRICE_DRIFT_RATIO]);
                    });
            })
            ->orderBy('id')
            ->chunkById(200, function ($negotiations): void {
                foreach ($negotiations as $negotiation) {
                    $product = $negotiation->product;
                    if ($negotiation->expires_at?->isPast()
                        || ! $product?->is_active
                        || $product->stock < max(1, (int) $negotiation->quantity)
                        || $negotiation->hasSignificantPriceChange($product)) {
                        $negotiation->update(['status' => Negotiation::STATUS_EXPIRED]);
                    }
                }
            });

        $disk = Storage::disk($images->diskName());
        $privateDisk = Storage::disk($images->privateDiskName());
        $referenced = ProductImage::query()->pluck('image_path')
            ->merge(OrderItem::query()->whereNotNull('product_image')->pluck('product_image'))
            ->merge(User::query()->pluck('avatar'))
            ->merge(SellerProfile::query()->pluck('store_logo'))
            ->merge(SellerProfile::query()->pluck('store_banner'))
            ->merge(Order::query()->whereNotNull('dispute_evidence_path')->pluck('dispute_evidence_path'))
            ->filter()
            ->flip();
        $referencedPaymentProofs = Order::query()
            ->whereNotNull('payment_proof_path')
            ->pluck('payment_proof_path')
            ->filter()
            ->flip();
        $cutoff = now()->subDay()->getTimestamp();
        $deleted = 0;

        foreach (['products', 'avatars', 'stores', 'disputes', 'tmp/visual-search'] as $directory) {
            foreach ($disk->allFiles($directory) as $path) {
                if (! $referenced->has($path) && ($disk->lastModified($path) < $cutoff)) {
                    $disk->delete($path);
                    $deleted++;
                }
            }
        }

        foreach ($privateDisk->allFiles('payment-proofs') as $path) {
            if (! $referencedPaymentProofs->has($path) && ($privateDisk->lastModified($path) < $cutoff)) {
                $privateDisk->delete($path);
                $deleted++;
            }
        }

        $this->info("Sinkronisasi selesai; {$deleted} file yatim dihapus.");

        return self::SUCCESS;
    }
}
