<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface FileStorageInterface
{
    public function contents(string $path, string $visibility): string;

    public function store(UploadedFile $file, string $directory, string $visibility): string;

    public function exists(string $path, string $visibility): bool;

    public function url(string $path, string $visibility): string;

    public function response(string $path, string $visibility): StreamedResponse;

    public function delete(string $path, string $visibility): bool;
}
