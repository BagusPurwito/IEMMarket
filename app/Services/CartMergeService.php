<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartMergeService
{
    public function mergeGuestCartToUser(?string $guestSessionId, User $user): int
    {
        if (! $guestSessionId) {
            return 0;
        }

        $guestCart = Cart::query()
            ->whereNull('user_id')
            ->where('session_id', $guestSessionId)
            ->with('items.product')
            ->first();

        if (! $guestCart) {
            return 0;
        }

        if ($guestCart->items->isEmpty()) {
            $guestCart->delete();

            return 0;
        }

        $ownSellerId = $user->sellerProfile?->id;

        return DB::transaction(function () use ($guestCart, $user, $ownSellerId): int {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
            $mergedCount = 0;

            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;
                if (! $product || ! $product->is_active || $product->stock < 1) {
                    continue;
                }

                // Prevent sellers from merging their own store listings into their cart.
                if ($ownSellerId !== null && (int) $product->seller_profile_id === (int) $ownSellerId) {
                    continue;
                }

                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                $pricing = $product->effectivePriceFor($user);
                $targetQty = min(
                    (int) $product->stock,
                    (int) ($existing?->quantity ?? 0) + (int) $guestItem->quantity
                );

                if ($targetQty < 1) {
                    continue;
                }

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => $targetQty,
                        'negotiation_id' => $pricing['negotiation']?->id,
                        'pricing_type' => $pricing['pricing_type'],
                        'unit_price_snapshot' => $pricing['price'],
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $product->id,
                        'negotiation_id' => $pricing['negotiation']?->id,
                        'quantity' => $targetQty,
                        'pricing_type' => $pricing['pricing_type'],
                        'unit_price_snapshot' => $pricing['price'],
                    ]);
                }

                $mergedCount++;
            }

            $guestCart->delete();

            return $mergedCount;
        });
    }
}
