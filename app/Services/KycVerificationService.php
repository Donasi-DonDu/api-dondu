<?php

namespace App\Services;

use App\Contracts\KycVerificationServiceInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class KycVerificationService implements KycVerificationServiceInterface
{
    public function verify(UploadedFile $ktpImage, UploadedFile $selfieImage): ?array
    {
        try {
            $response = Http::timeout(120)
                ->withHeaders(['X-API-Key' => (string) config('services.kyc.api_key')])
                ->attach('ktp_image', file_get_contents($ktpImage->getRealPath()), $ktpImage->getClientOriginalName())
                ->attach('selfie_image', file_get_contents($selfieImage->getRealPath()), $selfieImage->getClientOriginalName())
                ->post(rtrim((string) config('services.kyc.url'), '/').'/verify-kyc');

            if (! $response->successful() || $response->json('success') !== true) {
                $reason = 'KYC service returned HTTP '.$response->status().'.';
                Log::warning('KYC verification request failed.', ['status' => $response->status()]);

                return ['kyc_notes' => $reason];
            }

            Log::info('KYC verification request succeeded.', [
                'similarity_score' => $response->json('data.similarity_score'),
                'is_matched' => $response->json('data.is_matched'),
            ]);

            return $response->json('data');
        } catch (ConnectionException) {
            Log::warning('KYC verification request timed out or could not connect.');

            return ['kyc_notes' => 'KYC service timeout or connection failure.'];
        } catch (Throwable) {
            Log::warning('KYC verification request failed unexpectedly.');

            return ['kyc_notes' => 'KYC service returned an unexpected error.'];
        }
    }
}
