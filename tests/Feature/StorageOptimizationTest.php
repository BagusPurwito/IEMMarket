<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ImageStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_images_are_resized_to_webp_and_replaced_files_are_deleted(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('products/old.webp', 'old image');

        $source = imagecreatetruecolor(2400, 1200);
        $color = imagecolorallocate($source, 185, 110, 42);
        imagefill($source, 0, 0, $color);
        ob_start();
        imagepng($source);
        $png = ob_get_clean();
        imagedestroy($source);

        $file = UploadedFile::fake()->createWithContent('gear.png', (string) $png);
        $path = app(ImageStorageService::class)->storeUploadedImage($file, 'products', 'products/old.webp');

        $disk->assertMissing('products/old.webp');
        $disk->assertExists($path);
        $imageInfo = getimagesize($disk->path($path));

        $this->assertSame(IMAGETYPE_WEBP, $imageInfo[2]);
        $this->assertSame(1200, $imageInfo[0]);
        $this->assertSame(600, $imageInfo[1]);
    }

    public function test_sync_states_removes_stale_orphans_and_keeps_referenced_avatars(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('avatars/old.webp', 'old avatar');
        $disk->put('avatars/current.webp', 'current avatar');
        $disk->put('tmp/visual-search/stale.png', 'temporary image');
        $this->touchAsStale($disk->path('avatars/old.webp'));
        $this->touchAsStale($disk->path('tmp/visual-search/stale.png'));
        User::factory()->create(['avatar' => 'avatars/current.webp']);

        $this->artisan('iemmarket:sync-states')->assertSuccessful();

        $disk->assertMissing('avatars/old.webp');
        $disk->assertMissing('tmp/visual-search/stale.png');
        $disk->assertExists('avatars/current.webp');
    }

    private function touchAsStale(string $path): void
    {
        touch($path, now()->subDays(2)->getTimestamp());
    }
}
