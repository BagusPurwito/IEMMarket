<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ProductFormRequest;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ImageStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SellerProductController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->sellerProfile;
        $this->authorize('view', $seller);

        return view('seller.products.index', [
            'products' => $seller->products()
                ->with(['category.parent', 'primaryImage'])
                ->latest()
                ->paginate(12),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return $this->formView(new Product());
    }

    public function store(ProductFormRequest $request, ImageStorageService $imageStorage): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validated();
        $image = $data['image'];
        unset($data['image']);

        $imagePath = $this->storeImage($imageStorage, $image);

        try {
            DB::transaction(function () use ($request, $data, $imagePath): void {
                $product = $request->user()->sellerProfile->products()->create([
                    ...$this->productAttributes($data),
                    'slug' => $this->newSlug((string) $data['name']),
                    'is_active' => true,
                    'is_featured' => false,
                ]);

                $product->images()->create([
                    'image_path' => $imagePath,
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            });
        } catch (Throwable $exception) {
            $imageStorage->delete($imagePath);
            throw $exception;
        }

        return redirect()->route('seller.products.index')->with('status', __('seller.products.created'));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return $this->formView($product->load('primaryImage'));
    }

    public function update(
        ProductFormRequest $request,
        Product $product,
        ImageStorageService $imageStorage,
    ): RedirectResponse {
        $this->authorize('update', $product);

        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $newImagePath = $image ? $this->storeImage($imageStorage, $image) : null;
        $oldImagePath = null;

        try {
            $oldImagePath = DB::transaction(function () use ($product, $data, $newImagePath): ?string {
                $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $this->authorize('update', $lockedProduct);
                $lockedProduct->update($this->productAttributes($data));

                if ($newImagePath === null) {
                    return null;
                }

                $primaryImage = $lockedProduct->images()->where('is_primary', true)->lockForUpdate()->first();
                if ($primaryImage === null) {
                    $primaryImage = $lockedProduct->images()->lockForUpdate()->first();
                }

                if ($primaryImage === null) {
                    $lockedProduct->images()->create([
                        'image_path' => $newImagePath,
                        'is_primary' => true,
                        'sort_order' => 0,
                    ]);

                    return null;
                }

                $oldPath = $primaryImage->image_path;
                $primaryImage->update([
                    'image_path' => $newImagePath,
                    'is_primary' => true,
                ]);

                return $oldPath;
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                $imageStorage->delete($newImagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && $oldImagePath !== $newImagePath && ! $this->imageIsInOrderHistory($oldImagePath)) {
            $imageStorage->delete($oldImagePath);
        }

        return redirect()->route('seller.products.index')->with('status', __('seller.products.updated'));
    }

    public function setStatus(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $validated = $request->validate(['active' => ['required', 'boolean']]);

        $isActive = DB::transaction(function () use ($product, $validated): bool {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $this->authorize('update', $lockedProduct);
            $lockedProduct->is_active = (bool) $validated['active'];
            $lockedProduct->save();

            return $lockedProduct->is_active;
        });

        return redirect()->route('seller.products.index')->with(
            'status',
            __($isActive ? 'seller.products.activated' : 'seller.products.deactivated'),
        );
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        DB::transaction(function () use ($product): void {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $this->authorize('delete', $lockedProduct);

            foreach ($lockedProduct->images()->lockForUpdate()->get() as $image) {
                if (! $this->imageIsInOrderHistory($image->image_path)) {
                    $image->delete();
                }
            }

            $lockedProduct->update(['is_active' => false]);
            $lockedProduct->delete();
        });

        return redirect()->route('seller.products.index')->with('status', __('seller.products.deleted'));
    }

    private function formView(Product $product): View
    {
        $categories = Category::query()
            ->active()
            ->where(function ($query): void {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', fn ($parent) => $parent->where('is_active', true));
            })
            ->with('parent:id,name')
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);

        return view('seller.products.form', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    private function productAttributes(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value) === '' ? null : trim($value);
            }
        }

        $isNegotiable = (bool) ($data['is_negotiable'] ?? false);
        $data['is_negotiable'] = $isNegotiable;
        $data['min_negotiable_price'] = $isNegotiable && filled($data['min_negotiable_price'] ?? null)
            ? (int) $data['min_negotiable_price']
            : null;
        $data['max_nego_rounds'] = 3;

        return $data;
    }

    private function newSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'product', 195, '');

        return $base . '-' . Str::lower(Str::random(8));
    }

    private function storeImage(ImageStorageService $imageStorage, \Illuminate\Http\UploadedFile $image): string
    {
        try {
            return $imageStorage->storeUploadedImage($image, 'products', null, 1600, 84);
        } catch (InvalidArgumentException|RuntimeException) {
            throw ValidationException::withMessages([
                'image' => __('seller.products.image_storage_failed'),
            ]);
        }
    }

    private function imageIsInOrderHistory(string $path): bool
    {
        return OrderItem::query()->where('product_image', $path)->exists();
    }
}
