<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface KycVerificationServiceInterface
{
    public function verify(UploadedFile $ktpImage, UploadedFile $selfieImage): ?array;
}
