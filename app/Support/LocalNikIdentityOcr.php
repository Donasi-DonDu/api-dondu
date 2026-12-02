<?php

namespace App\Support;

use App\Contracts\IdentityOcrInterface;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

class LocalNikIdentityOcr implements IdentityOcrInterface
{
    /**
     * @param  array{ktp_number?: string|null, nik?: string|null, name?: string|null, birth_date?: string|null, gender?: string|null}  $identityData
     * @return array{nik: string, name: string, confidence: float, fields: array<string, mixed>}
     */
    public function extract(string $documentPath, array $identityData = []): array
    {
        $nik = preg_replace('/\D+/', '', (string) ($identityData['ktp_number'] ?? $identityData['nik'] ?? ''));
        $name = trim((string) ($identityData['name'] ?? ''));

        if ($nik === '') {
            return [
                'nik' => '',
                'name' => $name,
                'confidence' => 0.0,
                'fields' => [
                    'name' => $name,
                    'verification_method' => 'manual_review',
                    'manual_review_required' => true,
                ],
            ];
        }

        $identityFields = $this->validateNik($nik, $identityData);

        return [
            'nik' => $nik,
            'name' => $name,
            'confidence' => 1.0,
            'fields' => [
                ...$identityFields,
                'name' => $name,
                'verification_method' => 'local_validation',
                'manual_review_required' => true,
            ],
        ];
    }

    /**
     * @param  array{birth_date?: string|null, gender?: string|null}  $identityData
     * @return array{gender: string, nik_birth_date: string}
     */
    private function validateNik(string $nik, array $identityData): array
    {
        if (strlen($nik) !== 16 || ! ctype_digit($nik)) {
            throw ValidationException::withMessages(['ktp_number' => trans('fundraiser.ktp_number_invalid')]);
        }

        if (substr($nik, 0, 6) === '000000' || substr($nik, 0, 2) === '00') {
            throw ValidationException::withMessages(['ktp_number' => trans('fundraiser.ktp_number_invalid')]);
        }

        $rawDay = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $year = (int) substr($nik, 10, 2);
        $isFemale = $rawDay > 40;
        $day = $isFemale ? $rawDay - 40 : $rawDay;

        if ($day < 1 || $day > 31 || $month < 1 || $month > 12 || ! checkdate($month, $day, 2000 + $year) || substr($nik, 12, 4) === '0000') {
            throw ValidationException::withMessages(['ktp_number' => trans('fundraiser.ktp_number_invalid')]);
        }

        $gender = $isFemale ? 'female' : 'male';
        $providedGender = strtolower(trim((string) ($identityData['gender'] ?? '')));

        if ($providedGender !== '' && $providedGender !== $gender) {
            throw ValidationException::withMessages(['gender' => trans('fundraiser.identity_data_mismatch')]);
        }

        $providedBirthDate = trim((string) ($identityData['birth_date'] ?? ''));

        if ($providedBirthDate !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $providedBirthDate);

            if ($date === false || $date->format('Y-m-d') !== $providedBirthDate || (int) $date->format('d') !== $day || (int) $date->format('m') !== $month || (int) $date->format('y') !== $year) {
                throw ValidationException::withMessages(['birth_date' => trans('fundraiser.identity_data_mismatch')]);
            }
        }

        return [
            'gender' => $gender,
            'nik_birth_date' => sprintf('%02d-%02d-%02d', $day, $month, $year),
        ];
    }
}
