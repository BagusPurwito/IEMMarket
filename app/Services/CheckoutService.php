<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Negotiation;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly ShippingService $shippingService) {}

    /**
     * Allocate total voucher discount proportionally across split seller orders so
     * the sum of per-store discounts matches total discount to the exact rupiah.
     *
     * @param  array<int, int>  $sellerSubtotals  Keyed by seller_profile_id
     * @return array<int, int>
     */
    public function allocateProportionalDiscount(array $sellerSubtotals, int $totalDiscount): array
    {
        $totalSubtotal = array_sum($sellerSubtotals);
        if ($totalDiscount <= 0 || $totalSubtotal <= 0 || $sellerSubtotals === []) {
            return array_map(fn (): int => 0, $sellerSubtotals);
        }

        $allocations = [];
        $distributed = 0;
        $sellerIds = array_keys($sellerSubtotals);
        $lastSellerId = end($sellerIds);

        foreach ($sellerSubtotals as $sellerId => $subtotal) {
            if ($sellerId === $lastSellerId) {
                $allocations[$sellerId] = min($subtotal, max(0, $totalDiscount - $distributed));
            } else {
                $share = (int) floor(($totalDiscount * $subtotal) / $totalSubtotal);
                $share = min($subtotal, max(0, $share));
                $allocations[$sellerId] = $share;
                $distributed += $share;
            }
        }

        return $allocations;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return Collection<int, Order>
     */
    public function placeOrders(User $buyer, array $payload, ?Request $request = null): Collection
    {
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            throw ValidationException::withMessages(['idempotency_key' => 'Idempotency key wajib dikirim.']);
        }

        $paymentCode = (string) ($payload['payment_method_code'] ?? '');
        if (! isset(Order::PAYMENT_METHODS[$paymentCode])) {
            throw ValidationException::withMessages(['payment_method_code' => 'Metode pembayaran tidak valid.']);
        }
        $paymentMeta = Order::PAYMENT_METHODS[$paymentCode];

        $address = UserAddress::query()
            ->where('id', (int) ($payload['address_id'] ?? 0))
            ->where('user_id', $buyer->id)
            ->first();

        if ($address === null) {
            throw ValidationException::withMessages(['address_id' => 'Alamat pengiriman tidak ditemukan.']);
        }

        $selectedCouriers = is_array($payload['couriers'] ?? null) ? $payload['couriers'] : [];
        $buyerNotesBySeller = is_array($payload['buyer_notes'] ?? null) ? $payload['buyer_notes'] : [];
        $voucherCode = strtoupper(trim((string) ($payload['voucher_code'] ?? '')));

        return DB::transaction(function () use (
            $buyer,
            $idempotencyKey,
            $paymentCode,
            $paymentMeta,
            $address,
            $selectedCouriers,
            $buyerNotesBySeller,
            $voucherCode,
            $request
        ): Collection {
            // Return existing orders immediately on duplicate submission with the same idempotency_key.
            $existingOrders = Order::query()
                ->where('buyer_id', $buyer->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('items')
                ->get();

            if ($existingOrders->isNotEmpty()) {
                return $existingOrders;
            }

            $cart = Cart::query()->where('user_id', $buyer->id)->first();
            if (! $cart) {
                throw ValidationException::withMessages(['cart' => __('shop.checkout.empty_cart')]);
            }

            $cartItems = CartItem::query()
                ->where('cart_id', $cart->id)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('shop.checkout.empty_cart')]);
            }

            $productIds = $cartItems->pluck('product_id')->unique()->values()->all();
            $lockedProducts = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $sellerIds = $lockedProducts->pluck('seller_profile_id')->unique()->values()->all();
            $sellers = SellerProfile::query()->whereIn('id', $sellerIds)->get()->keyBy('id');

            $groupedBySeller = [];
            $sellerSubtotals = [];
            $sellerWeights = [];

            foreach ($cartItems as $cartItem) {
                /** @var ?Product $product */
                $product = $lockedProducts->get($cartItem->product_id);
                if (! $product || ! $product->is_active || $product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __('shop.cart.insufficient_stock', ['stock' => $product?->stock ?? 0]),
                    ]);
                }

                if ($buyer->sellerProfile && (int) $buyer->sellerProfile->id === (int) $product->seller_profile_id) {
                    throw ValidationException::withMessages(['cart' => __('shop.cart.own_product')]);
                }

                $seller = $sellers->get($product->seller_profile_id);
                if (! $seller || ! $seller->is_active) {
                    throw ValidationException::withMessages(['cart' => __('shop.checkout.empty_cart')]);
                }

                // Always recalculate server-side price (including 24h exclusive locked negotiation).
                $acceptedLock = Negotiation::query()
                    ->where('product_id', $product->id)
                    ->where('buyer_id', $buyer->id)
                    ->where('status', Negotiation::STATUS_ACCEPTED)
                    ->whereNull('used_at')
                    ->lockForUpdate()
                    ->latest('accepted_at')
                    ->first();
                if ($acceptedLock !== null && ! $acceptedLock->isLockValid($product)) {
                    $acceptedLock->update(['status' => Negotiation::STATUS_EXPIRED]);
                }

                $pricing = $product->effectivePriceFor($buyer);
                $negotiation = $pricing['negotiation'];
                if ($negotiation !== null) {
                    $lockedNego = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->first();
                    if (! $lockedNego || ! $lockedNego->isLockValid($product)) {
                        $pricing = [
                            'price' => (int) $product->price,
                            'original_price' => (int) $product->price,
                            'pricing_type' => OrderItem::PRICING_NORMAL,
                            'negotiation' => null,
                        ];
                    } else {
                        $lockedNego->update(['used_at' => now()]);
                    }
                }

                $unitPrice = (int) $pricing['price'];
                $lineTotal = $unitPrice * (int) $cartItem->quantity;
                $lineWeight = (int) $product->weight_grams * (int) $cartItem->quantity;

                $sellerId = (int) $seller->id;
                $groupedBySeller[$sellerId][] = [
                    'product' => $product,
                    'quantity' => (int) $cartItem->quantity,
                    'unit_price' => $unitPrice,
                    'original_unit_price' => (int) $pricing['original_price'],
                    'pricing_type' => (string) $pricing['pricing_type'],
                    'negotiation_id' => $pricing['negotiation']?->id,
                    'line_total' => $lineTotal,
                ];

                $sellerSubtotals[$sellerId] = ($sellerSubtotals[$sellerId] ?? 0) + $lineTotal;
                $sellerWeights[$sellerId] = ($sellerWeights[$sellerId] ?? 0) + $lineWeight;
            }

            $allSellersSubtotal = array_sum($sellerSubtotals);

            $voucher = null;
            $totalDiscount = 0;
            if ($voucherCode !== '') {
                $voucher = Voucher::query()->where('code', $voucherCode)->lockForUpdate()->first();
                if (! $voucher || ! $voucher->isValidForAmount($allSellersSubtotal, $buyer)) {
                    throw ValidationException::withMessages(['voucher_code' => __('shop.checkout.voucher_invalid')]);
                }
                $totalDiscount = $voucher->calculateDiscount($allSellersSubtotal);
                $voucher->increment('used_count');
            }

            $discountShares = $this->allocateProportionalDiscount($sellerSubtotals, $totalDiscount);
            $checkoutGroupCode = 'GRP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
            $paymentDueAt = now()->addHours(24);
            $createdOrders = collect();
            $isFirstOrder = true;

            foreach ($groupedBySeller as $sellerId => $lineEntries) {
                $seller = $sellers->get($sellerId);
                $courierSelection = $selectedCouriers[$sellerId] ?? $selectedCouriers[(string) $sellerId] ?? [];
                $courierCode = (string) ($courierSelection['courier_code'] ?? 'jne');
                $courierService = (string) ($courierSelection['courier_service'] ?? 'REG');

                $shippingRate = $this->shippingService->resolveSelectedRate(
                    $seller,
                    $sellerWeights[$sellerId],
                    $address->province_id,
                    $address->city_id,
                    $address->province_name,
                    $address->city_name,
                    $courierCode,
                    $courierService
                );

                if ($shippingRate === null) {
                    throw ValidationException::withMessages(['couriers' => __('shop.checkout.shipping_unavailable')]);
                }

                $subtotal = $sellerSubtotals[$sellerId];
                $shippingCost = (int) $shippingRate['cost'];
                $voucherDiscount = $discountShares[$sellerId] ?? 0;
                $serviceFee = $isFirstOrder ? (int) $paymentMeta['fee'] : 0;
                $isFirstOrder = false;

                $grandTotal = max(0, $subtotal + $shippingCost - $voucherDiscount + $serviceFee);
                $sellerPayoutAmount = $subtotal + $shippingCost;

                $order = Order::query()->create([
                    'order_number' => 'IEM-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'checkout_group_code' => $checkoutGroupCode,
                    'idempotency_key' => $idempotencyKey,
                    'buyer_id' => $buyer->id,
                    'seller_profile_id' => $sellerId,
                    'voucher_id' => $voucher?->id,
                    'voucher_code' => $voucher?->code,
                    'payment_method_code' => $paymentCode,
                    'payment_method_name' => $paymentMeta['name'],
                    'payment_virtual_account' => $paymentMeta['va_prefix'] . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
                    'shipping_recipient_name' => $address->recipient_name,
                    'shipping_recipient_phone' => $address->recipient_phone,
                    'shipping_province_name' => $address->province_name,
                    'shipping_city_id' => $address->city_id,
                    'shipping_city_name' => $address->city_name,
                    'shipping_district' => $address->district,
                    'shipping_postal_code' => $address->postal_code,
                    'shipping_full_address' => $address->full_address,
                    'courier_code' => $shippingRate['courier_code'],
                    'courier_name' => $shippingRate['courier_name'],
                    'courier_service' => $shippingRate['courier_service'],
                    'shipping_etd' => $shippingRate['etd'],
                    'total_weight_grams' => $sellerWeights[$sellerId],
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'voucher_discount' => $voucherDiscount,
                    'service_fee' => $serviceFee,
                    'grand_total' => $grandTotal,
                    'seller_payout_amount' => $sellerPayoutAmount,
                    'status' => Order::STATUS_PENDING_PAYMENT,
                    'payment_due_at' => $paymentDueAt,
                    'buyer_notes' => isset($buyerNotesBySeller[$sellerId]) ? trim((string) $buyerNotesBySeller[$sellerId]) : null,
                ]);

                foreach ($lineEntries as $entry) {
                    /** @var Product $prod */
                    $prod = $entry['product'];
                    $prod->decrement('stock', $entry['quantity']);

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $prod->id,
                        'negotiation_id' => $entry['negotiation_id'],
                        'product_name' => $prod->name,
                        'product_brand' => $prod->brand,
                        'product_image' => $prod->primaryImage?->image_path,
                        'product_specs_snapshot' => [
                            'condition' => $prod->condition,
                            'completeness' => $prod->completeness,
                            'driver' => $prod->driver_configuration,
                            'connector' => $prod->connector_type,
                            'termination' => $prod->termination_type,
                        ],
                        'pricing_type' => $entry['pricing_type'],
                        'unit_price' => $entry['unit_price'],
                        'original_unit_price' => $entry['original_unit_price'],
                        'quantity' => $entry['quantity'],
                        'weight_grams' => $prod->weight_grams,
                        'line_total' => $entry['line_total'],
                    ]);
                }

                Notification::query()->create([
                    'user_id' => $buyer->id,
                    'type' => Notification::TYPE_ORDER_STATUS,
                    'title' => 'Menunggu Pembayaran #' . $order->order_number,
                    'message' => 'Selesaikan pembayaran Rp' . number_format($grandTotal, 0, ',', '.') . ' sebelum ' . $paymentDueAt->format('d M Y H:i') . '.',
                    'action_url' => route('orders.show', $order->order_number, false),
                    'data' => ['order_number' => $order->order_number],
                ]);

                $createdOrders->push($order->load('items'));
            }

            CartItem::query()->where('cart_id', $cart->id)->delete();

            ActivityLog::record('checkout.completed', $buyer, $createdOrders->first(), 'Orders created via split checkout.', [
                'checkout_group_code' => $checkoutGroupCode,
                'orders_count' => $createdOrders->count(),
                'voucher_code' => $voucher?->code,
            ], $request);

            return $createdOrders;
        });
    }
}
