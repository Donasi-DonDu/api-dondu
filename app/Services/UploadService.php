<?php

namespace App\Services;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class UploadService
{
    public function __construct(private readonly FileStorageInterface $fileStorage) {}

    /**
     * @return array{type: string, path: string, url: string, visibility: string}
     */
    public function upload(User $user, UploadedFile $file, UploadType $type): array
    {
        $directory = $type->directory().'/'.$user->id;
        $path = $this->fileStorage->store($file, $directory, $type->visibility());

        return [
            'type' => $type->value,
            'path' => $path,
            'url' => $this->fileStorage->url($path, $type->visibility()),
            'visibility' => $type->visibility(),
        ];
    }
}
