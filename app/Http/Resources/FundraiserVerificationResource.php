<?php

namespace App\Http\Resources;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundraiserVerificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof FundraiserApplication) {
            return $this->formatApplication($this->resource, maskNik: false);
        }

        $user = $this->resource['user'];

        $application = $this->resource['application'] ?? null;
        $emailVerified = (bool) ($this->resource['email_verified'] ?? false);

        $checklist = [
            'email_verified' => $emailVerified,
            'ktp_verified' => $application !== null && $application->face_detected_in_ktp === true && ! empty($application->ktp_image_path),
            'face_verified' => $application !== null && $application->face_detected_in_selfie === true && $application->face_matched === true,
            'personal_data_completed' => $application !== null
                && ! empty($application->full_name)
                && ! empty($application->nik)
                && ! empty($application->birth_place)
                && $application->birth_date !== null
                && ! empty($application->phone)
                && ! empty($application->ktp_address)
                && ! empty($application->gender),
            'bank_account_completed' => $application !== null
                && ! empty($application->bank_name)
                && ! empty($application->bank_account_number)
                && ! empty($application->bank_account_holder),
        ];

        $normalizedStatus = $this->normalizeStatus($application?->status);

        return [
            'fundraiser_status' => $user->fundraiser_status,
            'application_number' => $application?->application_number,
            'status' => $normalizedStatus,
            'submitted_at' => $application?->submitted_at?->toISOString(),
            'rejection_reason' => $application?->rejection_reason,
            'admin_notes' => $application?->admin_notes,
            'reviewed_at' => $application?->reviewed_at?->toISOString(),
            'checklist' => $checklist,
            'kyc' => $application !== null ? [
                'extracted_nik' => $this->maskNik($application->extracted_nik),
                'face_detected_in_ktp' => $application->face_detected_in_ktp,
                'face_detected_in_selfie' => $application->face_detected_in_selfie,
                'face_similarity_score' => $application->face_similarity_score,
                'face_matched' => $application->face_matched,
                'kyc_notes' => $application->kyc_notes,
            ] : null,
            'application' => $application !== null ? $this->formatApplication($application, maskNik: true) : null,
        ];
    }

    private function formatApplication(FundraiserApplication $application, bool $maskNik): array
    {
        return [
            'id' => $application->id,
            'application_number' => $application->application_number,
            'full_name' => $application->full_name,
            'nik' => $maskNik ? $this->maskNik($application->nik) : $application->nik,
            'birth_place' => $application->birth_place,
            'birth_date' => $application->birth_date?->format('Y-m-d'),
            'phone' => $application->phone,
            'ktp_address' => $application->ktp_address,
            'gender' => $application->gender,
            'bank_name' => $application->bank_name,
            'bank_account_number' => $application->bank_account_number,
            'bank_account_holder' => $application->bank_account_holder,
            'status' => $this->normalizeStatus($application->status),
            'extracted_nik' => $maskNik ? $this->maskNik($application->extracted_nik) : $application->extracted_nik,
            'face_detected_in_ktp' => $application->face_detected_in_ktp,
            'face_detected_in_selfie' => $application->face_detected_in_selfie,
            'face_similarity_score' => $application->face_similarity_score,
            'face_matched' => $application->face_matched,
            'kyc_notes' => $application->kyc_notes,
            'rejection_reason' => $application->rejection_reason,
            'submitted_at' => $application->submitted_at?->toISOString(),
            'reviewed_at' => $application->reviewed_at?->toISOString(),
            'created_at' => $application->created_at?->toISOString(),
        ];
    }

    private function normalizeStatus(?FundraiserStatus $status): ?string
    {
        if ($status === null) {
            return null;
        }

        return $status === FundraiserStatus::PENDING_VERIFICATION
            ? FundraiserStatus::Pending->value
            : $status->value;
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        $length = strlen($nik);

        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($nik, 0, 4).str_repeat('*', $length - 8).substr($nik, -4);
    }
}
