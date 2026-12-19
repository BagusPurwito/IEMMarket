<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ActivateSellerRequest;
use App\Models\ActivityLog;
use App\Models\SellerProfile;
use App\Services\ImageStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SellerActivationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->isSeller()) {
            return redirect()->route('seller.dashboard')->with('status', __('seller.already_seller'));
        }

        return view('seller.activate', [
            'existingProfile' => $request->user()->sellerProfile,
        ]);
    }

    public function store(ActivateSellerRequest $request, ImageStorageService $imageStorage): RedirectResponse
    {
        $user = $request->user();
        $storeName = trim((string) $request->input('store_name'));
        $logoPath = $user->sellerProfile?->store_logo;

        if ($request->hasFile('store_logo')) {
            try {
                $logoPath = $imageStorage->storeUploadedImage(
                    $request->file('store_logo'),
                    'stores',
                    $logoPath,
                    512,
                    84
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['store_logo' => $e->getMessage()]);
            }
        }

        try {
            $seller = DB::transaction(function () use ($request, $user, $storeName, $logoPath): SellerProfile {
                $user->forceFill(['is_seller' => true])->save();

                $slug = $user->sellerProfile?->store_slug ?? $this->generateUniqueSlug($storeName);

                return SellerProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'store_name' => $storeName,
                        'store_slug' => $slug,
                        'store_logo' => $logoPath,
                        'description' => $request->filled('description') ? trim((string) $request->input('description')) : null,
                        'origin_province_id' => $request->input('origin_province_id'),
                        'origin_province_name' => trim((string) $request->input('origin_province_name')),
                        'origin_city_id' => $request->input('origin_city_id'),
                        'origin_city_name' => trim((string) $request->input('origin_city_name')),
                        'origin_postal_code' => trim((string) $request->input('origin_postal_code')),
                        'bank_name' => strtoupper(trim((string) $request->input('bank_name'))),
                        'bank_account_number' => trim((string) $request->input('bank_account_number')),
                        'bank_account_holder' => trim((string) $request->input('bank_account_holder')),
                        'is_active' => true,
                    ]
                );
            });
        } catch (Throwable $e) {
            if ($request->hasFile('store_logo')) {
                $imageStorage->delete($logoPath);
            }

            throw $e;
        }

        ActivityLog::record('seller.activated', $user, $seller, 'Seller store activated.', [
            'store_slug' => $seller->store_slug,
        ], $request);

        return redirect()->route('seller.dashboard')->with('status', __('seller.activated'));
    }

    private function generateUniqueSlug(string $storeName): string
    {
        $base = Str::slug($storeName) ?: 'toko-audio';
        $candidate = $base;

        while (SellerProfile::query()->where('store_slug', $candidate)->exists()) {
            $candidate = $base . '-' . Str::lower(Str::random(4));
        }

        return $candidate;
    }
}
