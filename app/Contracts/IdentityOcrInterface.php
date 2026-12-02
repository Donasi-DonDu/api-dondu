<?php

namespace App\Contracts;

interface IdentityOcrInterface
{
    /**
     * @param  array{ktp_number?: string|null, nik?: string|null, name?: string|null, birth_date?: string|null, gender?: string|null}  $identityData
     * @return array{nik: string, name: string, confidence: float, fields: array<string, mixed>}
     */
    public function extract(string $documentPath, array $identityData = []): array;
}
