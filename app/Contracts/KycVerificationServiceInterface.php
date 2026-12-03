<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface KycVerificationServiceInterface
{
    /** @return array<string, mixed>|null */
    public function verify(UploadedFile $ktpImage, UploadedFile $selfieImage): ?array;
}
