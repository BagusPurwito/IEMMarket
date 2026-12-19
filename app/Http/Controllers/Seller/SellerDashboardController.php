<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\UpdateSellerProfileRequest;
use App\Models\ActivityLog;
use App\Services\ImageStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class SellerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->sellerProfile;
        $this->authorize('view', $seller);

        $activeProductsCount = $seller->activeProducts()->count();
        $recentOrders = $seller->orders()->with('buyer')->limit(5)->get();
        $recentTransactions = $seller->balanceTransactions()->limit(5)->get();

        return view('seller.dashboard', [
            'seller' => $seller,
            'activeProductsCount' => $activeProductsCount,
            'recentOrders' => $recentOrders,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function editProfile(Request $request): View
    {
        $seller = $request->user()->sellerProfile;
        $this->authorize('update', $seller);

        return view('seller.profile', [
            'seller' => $seller,
        ]);
    }

    public function updateProfile(UpdateSellerProfileRequest $request, ImageStorageService $imageStorage): RedirectResponse
    {
        $seller = $request->user()->sellerProfile;
        $this->authorize('update', $seller);

        $logoPath = $seller->store_logo;
        $bannerPath = $seller->store_banner;

        if ($request->hasFile('store_logo')) {
            try {
                $logoPath = $imageStorage->storeUploadedImage(
                    $request->file('store_logo'),
                    'stores',
                    $seller->store_logo,
                    512,
                    84
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['store_logo' => $e->getMessage()]);
            }
        }

        if ($request->hasFile('store_banner')) {
            try {
                $bannerPath = $imageStorage->storeUploadedImage(
                    $request->file('store_banner'),
                    'stores',
                    $seller->store_banner,
                    1280,
                    82
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['store_banner' => $e->getMessage()]);
            }
        }

        $seller->update([
            'store_name' => trim((string) $request->input('store_name')),
            'store_logo' => $logoPath,
            'store_banner' => $bannerPath,
            'description' => $request->filled('description') ? trim((string) $request->input('description')) : null,
            'origin_province_id' => $request->input('origin_province_id'),
            'origin_province_name' => trim((string) $request->input('origin_province_name')),
            'origin_city_id' => $request->input('origin_city_id'),
            'origin_city_name' => trim((string) $request->input('origin_city_name')),
            'origin_postal_code' => trim((string) $request->input('origin_postal_code')),
            'bank_name' => strtoupper(trim((string) $request->input('bank_name'))),
            'bank_account_number' => trim((string) $request->input('bank_account_number')),
            'bank_account_holder' => trim((string) $request->input('bank_account_holder')),
        ]);

        ActivityLog::record('seller.profile_updated', $request->user(), $seller, 'Store profile updated.', [], $request);

        return redirect()->route('seller.profile.edit')->with('status', __('seller.store_profile_updated'));
    }
}
