<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()
            ->wishlists()
            ->with(['product.category', 'product.sellerProfile', 'product.primaryImage'])
            ->latest()
            ->paginate(12);

        return view('wishlist.index', [
            'items' => $items,
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ($user->sellerProfile && (int) $product->seller_profile_id === (int) $user->sellerProfile->id) {
            $message = __('shop.wishlist.own_product');

            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], Response::HTTP_FORBIDDEN);
            }

            return back()->withErrors(['wishlist' => $message]);
        }

        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $wishlisted = false;
            $message = __('shop.wishlist.removed');
        } else {
            Wishlist::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);
            $wishlisted = true;
            $message = __('shop.wishlist.added');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'wishlisted' => $wishlisted,
                'message' => $message,
            ], Response::HTTP_OK);
        }

        return back()->with('status', $message);
    }
}
