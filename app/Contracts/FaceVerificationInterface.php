<?php

namespace App\Contracts;

interface FaceVerificationInterface
{
    /**
     * @return array{matched: bool, liveness_passed: bool, match_score: float, liveness_score: float}
     */
    public function verify(string $documentPath, string $selfiePath): array;
}
