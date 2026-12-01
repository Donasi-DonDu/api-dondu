<?php

namespace App\Contracts;

interface IdentityOcrInterface
{
    /**
     * @return array{nik: string, name: string, confidence: float, fields: array<string, mixed>}
     */
    public function extract(string $documentPath): array;
}
