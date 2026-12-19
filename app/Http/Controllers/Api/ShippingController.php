<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\SellerProfile;
use App\Models\UserAddress;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShippingController extends Controller
{
    public function rates(Request $request, ShippingService $shippingService): JsonResponse
    {
        $validated = $request->validate([
            'seller_profile_id' => ['required', 'integer', 'exists:seller_profiles,id'],
            'address_id' => ['required', 'integer', 'exists:user_addresses,id'],
        ]);

        $user = $request->user();
        $address = UserAddress::query()->findOrFail((int) $validated['address_id']);
        $this->authorize('view', $address);

        $seller = SellerProfile::query()->where('is_active', true)->findOrFail((int) $validated['seller_profile_id']);

        $weightGrams = 0;
        $cart = Cart::query()->where('user_id', $user->id)->with('items.product')->first();
        if ($cart !== null) {
            foreach ($cart->items as $item) {
                if ($item->product && (int) $item->product->seller_profile_id === (int) $seller->id) {
                    $weightGrams += (int) $item->product->weight_grams * (int) $item->quantity;
                }
            }
        }

        $weightGrams = max(250, $weightGrams);

        $rates = $shippingService->getRates(
            $seller,
            $weightGrams,
            $address->province_id,
            $address->city_id,
            $address->province_name,
            $address->city_name
        );

        return response()->json([
            'status' => 'ok',
            'data' => [
                'seller_profile_id' => $seller->id,
                'weight_grams' => $weightGrams,
                'rates' => $rates,
            ],
        ], Response::HTTP_OK);
    }
}
