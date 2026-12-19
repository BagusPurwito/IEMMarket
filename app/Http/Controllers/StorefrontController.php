<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function show(Request $request, SellerProfile $sellerProfile): View
    {
        abort_unless($sellerProfile->is_active, 404);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => trim((string) $request->query('category', '')),
            'condition' => trim((string) $request->query('condition', '')),
            'sort' => trim((string) $request->query('sort', 'featured')),
        ];

        $products = $sellerProfile->products()
            ->where('is_active', true)
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->applyCatalogFilters($filters)
            ->sortCatalog($filters['sort'])
            ->paginate(12)
            ->withQueryString();

        $activeProductsCount = $sellerProfile->activeProducts()->count();
        $storeCategoryIds = $sellerProfile->activeProducts()->distinct()->pluck('category_id');
        $storeCategories = Category::query()->active()->whereIn('id', $storeCategoryIds)->orderBy('name')->get();

        return view('stores.show', [
            'seller' => $sellerProfile->load('user'),
            'products' => $products,
            'activeProductsCount' => $activeProductsCount,
            'storeCategories' => $storeCategories,
            'filters' => $filters,
        ]);
    }
}
