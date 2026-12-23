<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

class SeedImageHelper
{
    /**
     * Copy a seed asset to the public disk when the target does not exist yet.
     *
     * @param  string  $basename  Nama file tanpa ekstensi; .jpg/.jpeg/.webp dicoba berurutan.
     */
    public static function publish(
        string $assetDirectory,
        string $basename,
        string $targetDirectory,
        string $disk = 'public',
    ): ?string {
        $storage = Storage::disk($disk);

        foreach (['jpg', 'jpeg', 'webp'] as $extension) {
            $source = database_path("seeders/assets/{$assetDirectory}/{$basename}.{$extension}");

            if (! is_file($source)) {
                continue;
            }

            $target = trim($targetDirectory, '/')."/{$basename}.{$extension}";

            if (! $storage->exists($target)) {
                $contents = file_get_contents($source);

                if ($contents === false || ! $storage->put($target, $contents)) {
                    return null;
                }
            }

            return $target;
        }

        return null;
    }
}
