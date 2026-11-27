<?php

namespace App\Rules;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class OwnedUploadPath implements ValidationRule
{
    public function __construct(
        private readonly UploadType $type,
        private readonly FileStorageInterface $fileStorage,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = request()->user();
        $prefix = $this->type->directory().'/'.$user?->id.'/';

        if (! is_string($value)
            || filter_var($value, FILTER_VALIDATE_URL)
            || str_contains($value, '..')
            || str_contains($value, '//')
            || str_contains($value, '\\')
            || ! str_starts_with($value, $prefix)
            || ! $this->fileStorage->exists($value, $this->type->visibility())) {
            $fail(trans('upload.path_invalid'));
        }
    }
}
