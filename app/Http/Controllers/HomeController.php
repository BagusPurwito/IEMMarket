<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->roots()
            ->active()
            ->withCount('activeChildren')
            ->with(['activeChildren' => fn ($query) => $query->limit(5)])
            ->get();

        $featuredProducts = Product::query()
            ->active()
            ->inStock()
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->sortCatalog('featured')
            ->limit(8)
            ->get();

        $recentNegoDeals = Product::query()
            ->active()
            ->whereNotNull('last_nego_deal_price')
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->latest('last_nego_deal_at')
            ->limit(4)
            ->get();

        return view('home', [
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
            'recentNegoDeals' => $recentNegoDeals,
        ]);
    }
}
