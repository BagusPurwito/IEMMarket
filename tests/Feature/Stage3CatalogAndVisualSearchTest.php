<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage3CatalogAndVisualSearchTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_home_and_catalog_render_hierarchical_categories_and_nego_history_badge(): void
    {
        Storage::fake('public');
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('IEMMarket')
            ->assertSee('Moondrop Blessing 3 Hybrid IEM')
            ->assertSee('3.950.000');

        $this->get('/catalog?category=iem')
            ->assertOk()
            ->assertSee('catalog-explorer-app')
            ->assertSee('Moondrop Blessing 3 Hybrid IEM')
            ->assertSee('LETShuoer S12 Pro Planar Magnetic');
    }

    public function test_catalog_api_supports_hierarchical_categories_multi_filters_and_sorting(): void
    {
        Storage::fake('public');
        $this->seed();

        // Parent category "iem" must include all 6 seeded IEM sub-category products.
        $parentResponse = $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->getJson('/api/catalog/products?category=iem');

        $parentResponse->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.meta.total', 6);

        // Leaf category "iem-planar" narrows down to Planar IEM only.
        $leafResponse = $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->getJson('/api/catalog/products?category=iem-planar');

        $leafResponse->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.products.0.slug', 'letshuoer-s12-pro-planar');

        // Multi-parameter filter + price_asc sorting.
        $filtered = $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->getJson('/api/catalog/products?condition=used&completeness=fullset&termination_type=4.4mm&negotiable=1&sort=price_asc');

        $filtered->assertOk();
        $products = $filtered->json('data.products');
        $this->assertNotEmpty($products);
        $prices = array_column($products, 'price');
        $sortedPrices = $prices;
        sort($sortedPrices);
        $this->assertSame($sortedPrices, $prices);

        // Non-existent category yields empty list cleanly.
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->getJson('/api/catalog/products?category=does-not-exist')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 0);

        // Suspicious bot User-Agent blocked on API endpoint.
        $this->withHeaders(['User-Agent' => 'curl/8.5.0'])
            ->getJson('/api/catalog/products')
            ->assertForbidden();
    }

    public function test_visual_search_ranks_similar_products_via_gd_and_purges_temp_files(): void
    {
        Storage::fake('public');
        $this->seed();

        // Create a gold/amber square image matching Moondrop Blessing 3's palette.
        $img = imagecreatetruecolor(300, 300);
        $gold = imagecolorallocate($img, 212, 175, 55);
        imagefill($img, 0, 0, $gold);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);

        $upload = UploadedFile::fake()->createWithContent('query-iem.png', (string) $pngBytes);

        $response = $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/api/visual-search', ['image' => $upload], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'status',
                'data' => [
                    'query_signature' => ['dominant_rgb', 'dominant_color_hex', 'aspect_ratio'],
                    'matches',
                ],
            ]);

        $matches = $response->json('data.matches');
        $this->assertNotEmpty($matches);
        $this->assertArrayHasKey('similarity_percent', $matches[0]);
        $this->assertContains('moondrop-blessing-3-hybrid-iem', array_column(array_slice($matches, 0, 4), 'slug'));

        // Temporary uploaded image must be cleaned up immediately after processing.
        $this->assertSame([], Storage::disk('public')->allFiles('tmp'));

        // Invalid spoofed image rejected cleanly without leaving temp files.
        $spoofed = UploadedFile::fake()->createWithContent('bad.jpg', 'not-an-image');
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/api/visual-search', ['image' => $spoofed], ['Accept' => 'application/json'])
            ->assertStatus(422);

        $this->assertSame([], Storage::disk('public')->allFiles('tmp'));
        $this->assertGreaterThan(0, Product::query()->count());
    }
}
