<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\CartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $cart = $this->resolveCart($request, false);

        $grouped = collect();
        $totalSubtotal = 0;

        if ($cart !== null) {
            $cart->load(['items.product.primaryImage', 'items.product.sellerProfile', 'items.negotiation']);

            foreach ($cart->items as $item) {
                $product = $item->product;
                if (! $product) {
                    continue;
                }

                $pricing = $product->effectivePriceFor($user);
                if ((int) $item->unit_price_snapshot !== (int) $pricing['price']
                    || $item->pricing_type !== $pricing['pricing_type']) {
                    $item->update([
                        'unit_price_snapshot' => $pricing['price'],
                        'pricing_type' => $pricing['pricing_type'],
                        'negotiation_id' => $pricing['negotiation']?->id,
                    ]);
                }

                $totalSubtotal += $item->lineTotal();
            }

            $grouped = $cart->items->groupBy(fn (CartItem $item): int => (int) ($item->product?->seller_profile_id ?? 0));
        }

        return view('cart.index', [
            'cart' => $cart,
            'groupedItems' => $grouped,
            'totalSubtotal' => $totalSubtotal,
        ]);
    }

    public function store(CartItemRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $product = Product::query()->active()->whereKey((int) $request->input('product_id'))->firstOrFail();

        if ($user?->sellerProfile && (int) $user->sellerProfile->id === (int) $product->seller_profile_id) {
            return $this->errorResponse($request, __('shop.cart.own_product'), Response::HTTP_FORBIDDEN);
        }

        $quantity = (int) $request->input('quantity', 1);
        if ($product->stock < $quantity) {
            return $this->errorResponse(
                $request,
                __('shop.cart.insufficient_stock', ['stock' => $product->stock]),
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $cart = $this->resolveCart($request, true);
        $existing = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->first();

        $newQty = min($product->stock, ($existing?->quantity ?? 0) + $quantity);
        $pricing = $user ? $product->effectivePriceFor($user) : [
            'price' => (int) $product->price,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'negotiation' => null,
        ];

        $cartItem = CartItem::query()->updateOrCreate(
            ['cart_id' => $cart->id, 'product_id' => $product->id],
            [
                'quantity' => $newQty,
                'negotiation_id' => $pricing['negotiation']?->id,
                'pricing_type' => $pricing['pricing_type'],
                'unit_price_snapshot' => $pricing['price'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => __('shop.cart.added'),
                'data' => [
                    'item' => $cartItem,
                    'total_quantity' => $cart->totalQuantity(),
                ],
            ], Response::HTTP_CREATED);
        }

        return redirect()->route('cart.index')->with('status', __('shop.cart.added'));
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $this->authorizeCartItem($request, $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $product = $cartItem->product;
        if (! $product || ! $product->is_active || $product->stock < $validated['quantity']) {
            return $this->errorResponse(
                $request,
                __('shop.cart.insufficient_stock', ['stock' => $product?->stock ?? 0]),
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $user = $request->user();
        $pricing = $user ? $product->effectivePriceFor($user) : [
            'price' => (int) $product->price,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'negotiation' => null,
        ];

        $cartItem->update([
            'quantity' => $validated['quantity'],
            'negotiation_id' => $pricing['negotiation']?->id,
            'pricing_type' => $pricing['pricing_type'],
            'unit_price_snapshot' => $pricing['price'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => __('shop.cart.updated')], Response::HTTP_OK);
        }

        return redirect()->route('cart.index')->with('status', __('shop.cart.updated'));
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $this->authorizeCartItem($request, $cartItem);
        $cartItem->delete();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => __('shop.cart.removed')], Response::HTTP_OK);
        }

        return redirect()->route('cart.index')->with('status', __('shop.cart.removed'));
    }

    private function resolveCart(Request $request, bool $createIfMissing): ?Cart
    {
        $user = $request->user();

        if ($user !== null) {
            return $createIfMissing
                ? Cart::query()->firstOrCreate(['user_id' => $user->id])
                : Cart::query()->where('user_id', $user->id)->first();
        }

        $sessionId = $request->session()->getId();

        return $createIfMissing
            ? Cart::query()->firstOrCreate(['session_id' => $sessionId], ['user_id' => null])
            : Cart::query()->whereNull('user_id')->where('session_id', $sessionId)->first();
    }

    private function authorizeCartItem(Request $request, CartItem $cartItem): void
    {
        $cart = $cartItem->cart;
        $user = $request->user();

        if ($user !== null) {
            abort_unless($cart && (int) $cart->user_id === (int) $user->id, Response::HTTP_FORBIDDEN);

            return;
        }

        abort_unless(
            $cart && $cart->user_id === null && $cart->session_id === $request->session()->getId(),
            Response::HTTP_FORBIDDEN
        );
    }

    private function errorResponse(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], $status);
        }

        return back()->withErrors(['cart' => $message]);
    }
}
