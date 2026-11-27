<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface FileStorageInterface
{
    public function store(UploadedFile $file, string $directory, string $visibility): string;

    public function exists(string $path, string $visibility): bool;

    public function url(string $path, string $visibility): string;

    public function delete(string $path, string $visibility): bool;
}
