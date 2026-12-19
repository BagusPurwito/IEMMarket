<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\CheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Voucher;
use App\Services\CheckoutService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController extends Controller
{
    public function index(Request $request, ShippingService $shippingService): View|RedirectResponse
    {
        $user = $request->user()->load('addresses');
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->with(['items.product.primaryImage', 'items.product.sellerProfile', 'items.negotiation'])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => __('shop.checkout.empty_cart')]);
        }

        $defaultAddress = $user->addresses->firstWhere('is_default', true) ?? $user->addresses->first();
        $sellerGroups = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product || ! $product->is_active || $product->stock < $item->quantity) {
                return redirect()->route('cart.index')->withErrors([
                    'cart' => __('shop.cart.insufficient_stock', ['stock' => $product?->stock ?? 0]),
                ]);
            }

            $pricing = $product->effectivePriceFor($user);
            $seller = $product->sellerProfile;
            $sid = (int) $seller->id;

            if (! isset($sellerGroups[$sid])) {
                $sellerGroups[$sid] = [
                    'seller_profile_id' => $sid,
                    'store_name' => $seller->store_name,
                    'origin_city_name' => $seller->origin_city_name,
                    'items' => [],
                    'subtotal' => 0,
                    'weight_grams' => 0,
                    'rates' => [],
                ];
            }

            $lineTotal = (int) $pricing['price'] * (int) $item->quantity;
            $sellerGroups[$sid]['items'][] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'image_url' => $product->primaryImage?->url,
                'pricing_type' => $pricing['pricing_type'],
                'unit_price' => (int) $pricing['price'],
                'original_price' => (int) $pricing['original_price'],
                'quantity' => (int) $item->quantity,
                'line_total' => $lineTotal,
            ];
            $sellerGroups[$sid]['subtotal'] += $lineTotal;
            $sellerGroups[$sid]['weight_grams'] += (int) $product->weight_grams * (int) $item->quantity;
        }

        if ($defaultAddress !== null) {
            foreach ($sellerGroups as $sid => $group) {
                $sellerModel = $cart->items->first(fn ($i): bool => (int) $i->product?->seller_profile_id === $sid)?->product?->sellerProfile;
                if ($sellerModel) {
                    $sellerGroups[$sid]['rates'] = $shippingService->getRates(
                        $sellerModel,
                        $group['weight_grams'],
                        $defaultAddress->province_id,
                        $defaultAddress->city_id,
                        $defaultAddress->province_name,
                        $defaultAddress->city_name
                    );
                }
            }
        }

        $payload = [
            'idempotency_key' => Str::uuid()->toString(),
            'addresses' => $user->addresses->map(fn ($addr): array => [
                'id' => $addr->id,
                'label' => $addr->label,
                'recipient_name' => $addr->recipient_name,
                'recipient_phone' => $addr->recipient_phone,
                'formatted' => $addr->formattedAddress(),
                'is_default' => (bool) $addr->is_default,
            ])->values()->all(),
            'seller_groups' => array_values($sellerGroups),
            'payment_methods' => collect(Order::PAYMENT_METHODS)->map(fn (array $meta, string $code): array => [
                'code' => $code,
                'name' => $meta['name'],
                'category' => $meta['category'],
                'fee' => $meta['fee'],
            ])->values()->all(),
        ];

        return view('checkout.index', [
            'checkoutPayload' => $payload,
        ]);
    }

    public function previewVoucher(Request $request, CheckoutService $checkoutService): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $cart = Cart::query()->where('user_id', $user->id)->with('items.product')->first();
        if (! $cart || $cart->items->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => __('shop.checkout.empty_cart')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $sellerSubtotals = [];
        foreach ($cart->items as $item) {
            if (! $item->product) {
                continue;
            }
            $pricing = $item->product->effectivePriceFor($user);
            $sid = (int) $item->product->seller_profile_id;
            $sellerSubtotals[$sid] = ($sellerSubtotals[$sid] ?? 0) + ((int) $pricing['price'] * (int) $item->quantity);
        }

        $totalSubtotal = array_sum($sellerSubtotals);
        $voucher = Voucher::query()->where('code', strtoupper(trim($validated['voucher_code'])))->first();

        if (! $voucher || ! $voucher->isValidForAmount($totalSubtotal, $user)) {
            return response()->json([
                'status' => 'error',
                'message' => __('shop.checkout.voucher_invalid'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $discount = $voucher->calculateDiscount($totalSubtotal);
        $allocations = $checkoutService->allocateProportionalDiscount($sellerSubtotals, $discount);

        return response()->json([
            'status' => 'ok',
            'data' => [
                'code' => $voucher->code,
                'name' => $voucher->name,
                'total_discount' => $discount,
                'allocations' => $allocations,
                'message' => __('shop.checkout.voucher_valid', ['discount' => 'Rp' . number_format($discount, 0, ',', '.')]),
            ],
        ], Response::HTTP_OK);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkoutService): RedirectResponse|JsonResponse
    {
        $orders = $checkoutService->placeOrders($request->user(), $request->validated(), $request);

        $redirectUrl = $orders->count() === 1
            ? route('orders.show', $orders->first()->order_number)
            : route('orders.index', ['group' => $orders->first()->checkout_group_code]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => __('shop.checkout.success'),
                'data' => [
                    'orders' => $orders,
                    'redirect_url' => $redirectUrl,
                ],
            ], Response::HTTP_CREATED);
        }

        return redirect($redirectUrl)->with('status', __('shop.checkout.success'));
    }
}
