<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ResolvesStorageUrl
{
    protected function resolveStorageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $disk = config('filesystems.default', 'public');

        return Storage::disk($disk === 'local' ? 'public' : $disk)->url($path);
    }
}
