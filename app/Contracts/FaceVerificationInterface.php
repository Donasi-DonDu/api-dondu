<?php

namespace App\Contracts;

interface FaceVerificationInterface
{
    /**
     * @return array{matched: bool, liveness_passed: bool, match_score: float, liveness_score: float, manual_review?: bool}
     */
    public function verify(string $documentPath, string $selfiePath): array;
}
