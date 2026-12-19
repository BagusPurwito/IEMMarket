<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class VisualSearchService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly ImageStorageService $imageStorage) {}

    /**
     * Analyze an uploaded photo in temporary storage via GD, rank matching catalog
     * products by RGB histogram, dominant color, and aspect ratio, then purge temp file.
     *
     * @return array{query_signature: array{dominant_rgb: array{0: int, 1: int, 2: int}, dominant_color_hex: string, aspect_ratio: float}, matches: array<int, array<string, mixed>>}
     */
    public function searchByUploadedImage(UploadedFile $file, int $limit = 8): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded image is invalid.');
        }

        $size = $file->getSize();
        if ($size === false || $size <= 0 || $size > ImageStorageService::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Image size must not exceed 3MB.');
        }

        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Only JPG, PNG, and WEBP images are allowed.');
        }

        $rawBinary = @file_get_contents($file->getRealPath());
        if ($rawBinary === false || @getimagesizefromstring($rawBinary) === false) {
            throw new InvalidArgumentException('Uploaded file is not a readable image.');
        }

        $disk = Storage::disk($this->imageStorage->diskName());
        $tempPath = 'tmp/visual-search/' . Str::uuid()->toString() . '.' . self::ALLOWED_MIMES[$mime];

        try {
            if (! $disk->put($tempPath, $rawBinary)) {
                throw new RuntimeException('Unable to store temporary visual search image.');
            }

            $signature = $this->extractSignatureFromBinary($rawBinary);
            $matches = $this->rankMatchingProducts($signature, $limit);

            return [
                'query_signature' => [
                    'dominant_rgb' => $signature['dominant_rgb'],
                    'dominant_color_hex' => $signature['dominant_color_hex'],
                    'aspect_ratio' => $signature['aspect_ratio'],
                ],
                'matches' => $matches,
            ];
        } finally {
            if ($disk->exists($tempPath)) {
                $disk->delete($tempPath);
            }
        }
    }

    /**
     * @return array{dominant_rgb: array{0: int, 1: int, 2: int}, dominant_color_hex: string, aspect_ratio: float, histogram: array<int, float>}
     */
    public function extractSignatureFromBinary(string $binary): array
    {
        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            throw new InvalidArgumentException('Unable to decode image via GD.');
        }

        $width = max(1, imagesx($image));
        $height = max(1, imagesy($image));
        $aspectRatio = round($width / $height, 4);

        $bins = array_fill(0, 27, 0);
        $sampleCount = 0;

        $sumR = 0;
        $sumG = 0;
        $sumB = 0;
        $vibrantR = 0;
        $vibrantG = 0;
        $vibrantB = 0;
        $vibrantCount = 0;

        $steps = 28;
        $startX = (int) floor($width * 0.12);
        $endX = max($startX + 1, (int) ceil($width * 0.88));
        $startY = (int) floor($height * 0.12);
        $endY = max($startY + 1, (int) ceil($height * 0.88));
        $stepX = max(1, intdiv($endX - $startX, $steps));
        $stepY = max(1, intdiv($endY - $startY, $steps));

        for ($y = $startY; $y < $endY; $y += $stepY) {
            for ($x = $startX; $x < $endX; $x += $stepX) {
                $colorIndex = imagecolorat($image, $x, $y);
                $rgba = imagecolorsforindex($image, $colorIndex);
                $r = (int) $rgba['red'];
                $g = (int) $rgba['green'];
                $b = (int) $rgba['blue'];

                $rBin = min(2, intdiv($r, 86));
                $gBin = min(2, intdiv($g, 86));
                $bBin = min(2, intdiv($b, 86));
                $bins[($rBin * 9) + ($gBin * 3) + $bBin]++;
                $sampleCount++;

                $sumR += $r;
                $sumG += $g;
                $sumB += $b;

                // Focus dominant tint on non-backdrop pixels when present.
                if (max($r, $g, $b) > 45 && min($r, $g, $b) < 235) {
                    $vibrantR += $r;
                    $vibrantG += $g;
                    $vibrantB += $b;
                    $vibrantCount++;
                }
            }
        }

        imagedestroy($image);

        $histogram = array_map(
            fn (int $count): float => round($count / max(1, $sampleCount), 4),
            $bins
        );

        $dominantRgb = $vibrantCount > 0
            ? [intdiv($vibrantR, $vibrantCount), intdiv($vibrantG, $vibrantCount), intdiv($vibrantB, $vibrantCount)]
            : [intdiv($sumR, max(1, $sampleCount)), intdiv($sumG, max(1, $sampleCount)), intdiv($sumB, max(1, $sampleCount))];

        return [
            'dominant_rgb' => $dominantRgb,
            'dominant_color_hex' => sprintf('#%02X%02X%02X', $dominantRgb[0], $dominantRgb[1], $dominantRgb[2]),
            'aspect_ratio' => $aspectRatio,
            'histogram' => $histogram,
        ];
    }

    /**
     * @param  array{dominant_rgb: array{0: int, 1: int, 2: int}, aspect_ratio: float, histogram: array<int, float>}  $query
     * @return array<int, array<string, mixed>>
     */
    private function rankMatchingProducts(array $query, int $limit): array
    {
        $products = Product::query()
            ->active()
            ->inStock()
            ->with(['category', 'sellerProfile', 'primaryImage'])
            ->whereNotNull('visual_signature')
            ->get();

        $scored = [];

        foreach ($products as $product) {
            $sig = is_array($product->visual_signature) ? $product->visual_signature : [];
            $candidateHist = $sig['histogram'] ?? null;
            $candidateRgb = $sig['dominant_rgb'] ?? null;
            $candidateRatio = (float) ($sig['aspect_ratio'] ?? 1.0);

            if (! is_array($candidateHist) || count($candidateHist) !== 27 || ! is_array($candidateRgb) || count($candidateRgb) !== 3) {
                continue;
            }

            $l1Distance = 0.0;
            for ($i = 0; $i < 27; $i++) {
                $l1Distance += abs((float) $query['histogram'][$i] - (float) $candidateHist[$i]);
            }
            $histogramSimilarity = max(0.0, 1.0 - ($l1Distance * 0.5));

            $dr = $query['dominant_rgb'][0] - (int) $candidateRgb[0];
            $dg = $query['dominant_rgb'][1] - (int) $candidateRgb[1];
            $db = $query['dominant_rgb'][2] - (int) $candidateRgb[2];
            $rgbDistance = sqrt(($dr * $dr) + ($dg * $dg) + ($db * $db));
            $colorSimilarity = max(0.0, 1.0 - ($rgbDistance / 441.673));

            $ratioDenominator = max(1.0, $query['aspect_ratio'], $candidateRatio);
            $ratioSimilarity = max(0.0, 1.0 - (abs($query['aspect_ratio'] - $candidateRatio) / $ratioDenominator));

            $score = ($histogramSimilarity * 0.55) + ($colorSimilarity * 0.35) + ($ratioSimilarity * 0.10);
            $scored[] = [
                'score' => $score,
                'payload' => $product->toCatalogCardArray($score * 100),
            ];
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_map(
            fn (array $entry): array => $entry['payload'],
            array_slice($scored, 0, $limit)
        );
    }
}
