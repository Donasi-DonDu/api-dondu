<?php

namespace App\Support;

use App\Contracts\FileStorageInterface;
use App\Contracts\IdentityOcrInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpIdentityOcr implements IdentityOcrInterface
{
    public function __construct(private readonly FileStorageInterface $fileStorage) {}

    public function extract(string $documentPath): array
    {
        $url = (string) config('services.identity_verification.ocr_url');

        if ($url === '') {
            throw new RuntimeException('Identity OCR service is not configured.');
        }

        $response = Http::timeout((int) config('services.identity_verification.timeout', 30))
            ->attach('file', $this->fileStorage->contents($documentPath, 'private'), basename($documentPath))
            ->post($url);

        if (! $response->successful()) {
            throw new RuntimeException('Identity OCR service failed.');
        }

        $data = $response->json('data');
        $nik = preg_replace('/\D+/', '', (string) ($data['nik'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));

        if (! is_string($nik) || strlen($nik) !== 16 || $name === '') {
            throw new RuntimeException('Identity OCR returned incomplete data.');
        }

        return [
            'nik' => $nik,
            'name' => $name,
            'confidence' => (float) ($data['confidence'] ?? 0),
            'fields' => is_array($data) ? $data : [],
        ];
    }
}
