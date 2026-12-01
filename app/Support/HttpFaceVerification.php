<?php

namespace App\Support;

use App\Contracts\FaceVerificationInterface;
use App\Contracts\FileStorageInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpFaceVerification implements FaceVerificationInterface
{
    public function __construct(private readonly FileStorageInterface $fileStorage) {}

    public function verify(string $documentPath, string $selfiePath): array
    {
        $url = (string) config('services.identity_verification.face_url');

        if ($url === '') {
            throw new RuntimeException('Face verification service is not configured.');
        }

        $response = Http::timeout((int) config('services.identity_verification.timeout', 30))
            ->attach('document', $this->fileStorage->contents($documentPath, 'private'), basename($documentPath))
            ->attach('selfie', $this->fileStorage->contents($selfiePath, 'private'), basename($selfiePath))
            ->post($url);

        if (! $response->successful()) {
            throw new RuntimeException('Face verification service failed.');
        }

        $data = $response->json('data');

        return [
            'matched' => (bool) ($data['matched'] ?? false),
            'liveness_passed' => (bool) ($data['liveness_passed'] ?? false),
            'match_score' => (float) ($data['match_score'] ?? 0),
            'liveness_score' => (float) ($data['liveness_score'] ?? 0),
        ];
    }
}
