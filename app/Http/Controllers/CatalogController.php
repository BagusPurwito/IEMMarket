<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $paginator = $this->queryProducts($filters);

        $categories = Category::query()
            ->roots()
            ->active()
            ->with('activeChildren')
            ->get();

        $facets = [
            'brands' => Product::query()->active()->distinct()->orderBy('brand')->pluck('brand')->values()->all(),
            'driver_types' => Product::query()->active()->whereNotNull('driver_type')->distinct()->orderBy('driver_type')->pluck('driver_type')->values()->all(),
            'connector_types' => Product::query()->active()->whereNotNull('connector_type')->where('connector_type', '!=', 'N/A')->distinct()->orderBy('connector_type')->pluck('connector_type')->values()->all(),
            'termination_types' => Product::query()->active()->whereNotNull('termination_type')->where('termination_type', '!=', 'N/A')->distinct()->orderBy('termination_type')->pluck('termination_type')->values()->all(),
        ];

        $initialPayload = [
            'filters' => $filters,
            'products' => $paginator->getCollection()->map(fn (Product $p): array => $p->toCatalogCardArray())->values()->all(),
            'meta' => $this->formatPaginationMeta($paginator),
            'categories' => $categories->map(fn (Category $cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'children' => $cat->activeChildren->map(fn (Category $child): array => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'slug' => $child->slug,
                ])->values()->all(),
            ])->values()->all(),
            'facets' => $facets,
        ];

        return view('catalog.index', [
            'paginator' => $paginator,
            'categories' => $categories,
            'filters' => $filters,
            'initialPayload' => $initialPayload,
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $filters = $this->extractFilters($request);
        $perPage = min(24, max(1, (int) $request->query('per_page', 12)));
        $paginator = $this->queryProducts($filters, $perPage);

        $activeCategory = null;
        if ($filters['category'] !== '') {
            $category = Category::query()->active()->where('slug', $filters['category'])->with('parent')->first();
            if ($category !== null) {
                $activeCategory = [
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'parent_name' => $category->parent?->name,
                    'description' => $category->description,
                ];
            }
        }

        return response()->json([
            'status' => 'ok',
            'data' => [
                'products' => $paginator->getCollection()->map(fn (Product $p): array => $p->toCatalogCardArray())->values()->all(),
                'meta' => $this->formatPaginationMeta($paginator),
                'active_category' => $activeCategory,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'category' => trim((string) $request->query('category', '')),
            'condition' => trim((string) $request->query('condition', '')),
            'completeness' => trim((string) $request->query('completeness', '')),
            'driver_type' => trim((string) $request->query('driver_type', '')),
            'connector_type' => trim((string) $request->query('connector_type', '')),
            'termination_type' => trim((string) $request->query('termination_type', '')),
            'brand' => trim((string) $request->query('brand', '')),
            'min_price' => $request->query('min_price', ''),
            'max_price' => $request->query('max_price', ''),
            'negotiable' => $request->boolean('negotiable'),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => trim((string) $request->query('sort', 'featured')),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryProducts(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return Product::query()
            ->active()
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->applyCatalogFilters($filters)
            ->sortCatalog((string) $filters['sort'])
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    private function formatPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
