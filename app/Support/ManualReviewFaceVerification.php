<?php

namespace App\Support;

use App\Contracts\FaceVerificationInterface;
use App\Contracts\FileStorageInterface;
use RuntimeException;

class ManualReviewFaceVerification implements FaceVerificationInterface
{
    public function __construct(private readonly FileStorageInterface $fileStorage) {}

    /**
     * @return array{matched: bool, liveness_passed: bool, match_score: float, liveness_score: float, manual_review: bool}
     */
    public function verify(string $documentPath, string $selfiePath): array
    {
        foreach ([$documentPath, $selfiePath] as $path) {
            if (! $this->fileStorage->exists($path, 'private') || $this->fileStorage->contents($path, 'private') === '') {
                throw new RuntimeException(trans('fundraiser.identity_document_invalid'));
            }
        }

        return [
            'matched' => true,
            'liveness_passed' => true,
            'match_score' => 0.0,
            'liveness_score' => 0.0,
            'manual_review' => true,
        ];
    }
}
