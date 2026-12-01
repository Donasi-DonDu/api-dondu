<?php

namespace App\Support;

use App\Contracts\FileStorageInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaravelFileStorage implements FileStorageInterface
{
    private const PRIVATE_URL_LIFETIME_MINUTES = 10;

    public function contents(string $path, string $visibility): string
    {
        return Storage::disk($this->disk($visibility))->get($path) ?? '';
    }

    public function store(UploadedFile $file, string $directory, string $visibility): string
    {
        $extension = $file->guessExtension() ?: $file->extension() ?: 'bin';
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = Storage::disk($this->disk($visibility))->putFileAs($directory, $file, $filename);

        if ($path === false) {
            throw new RuntimeException('Unable to store uploaded file.');
        }

        return $path;
    }

    public function exists(string $path, string $visibility): bool
    {
        return Storage::disk($this->disk($visibility))->exists($path);
    }

    public function url(string $path, string $visibility): string
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->disk($visibility));

        return $visibility === 'private'
            ? $disk->temporaryUrl($path, now()->addMinutes(self::PRIVATE_URL_LIFETIME_MINUTES))
            : $disk->url($path);
    }

    public function response(string $path, string $visibility): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->disk($visibility));

        return $disk->response($path);
    }

    public function delete(string $path, string $visibility): bool
    {
        return Storage::disk($this->disk($visibility))->delete($path);
    }

    private function disk(string $visibility): string
    {
        return match ($visibility) {
            'public' => 'public',
            'private' => 'local',
            default => throw new InvalidArgumentException('Unsupported file visibility.'),
        };
    }
}
