<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        if (! $product->is_active || ! $product->sellerProfile || ! $product->sellerProfile->is_active) {
            abort(404);
        }

        $product->increment('views_count');

        $product->load([
            'category.parent',
            'sellerProfile',
            'images',
            'questions' => fn ($q) => $q->visible()->with(['user', 'answeredBy']),
            'reviews.user',
        ]);

        $pricing = $product->effectivePriceFor(auth()->user());

        $relatedProducts = Product::query()
            ->active()
            ->inStock()
            ->where('id', '!=', $product->id)
            ->when($product->category, fn ($q) => $q->inCategory($product->category))
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->sortCatalog('popular')
            ->limit(4)
            ->get();

        return view('products.show', [
            'product' => $product,
            'pricing' => $pricing,
            'relatedProducts' => $relatedProducts,
            'isOwnProduct' => auth()->check()
                && auth()->user()->sellerProfile !== null
                && (int) auth()->user()->sellerProfile->id === (int) $product->seller_profile_id,
        ]);
    }
}
