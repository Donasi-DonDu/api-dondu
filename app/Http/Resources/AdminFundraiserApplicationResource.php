<?php

namespace App\Http\Resources;

use App\Enums\FundraiserStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminFundraiserApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'application_number' => $this->application_number,
            'ktp_number' => $this->ktp_number,
            'has_ktp_document' => ! empty($this->ktp_image_url),
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'phone' => $this->phone,
            'ktp_address' => $this->ktp_address,
            'gender' => $this->gender,
            'bank_name' => $this->bank_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_account_name' => $this->bank_account_name,
            'bank_account_holder' => $this->bank_account_holder,
            'agreed_terms' => $this->agreed_terms,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'status' => $this->status,
            'admin_notes' => $this->admin_notes,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'fundraiser_status' => $this->user->fundraiser_status,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            $this->mergeWhen($this->full_name !== null || $this->ktp_image_path !== null, [
                'full_name' => $this->full_name,
                'nik' => $this->nik,
                'has_selfie_document' => ! empty($this->selfie_image_path),
                'extracted_nik' => $this->extracted_nik,
                'face_detected_in_ktp' => $this->face_detected_in_ktp,
                'face_detected_in_selfie' => $this->face_detected_in_selfie,
                'face_similarity_score' => $this->face_similarity_score,
                'face_matched' => $this->face_matched,
                'kyc_notes' => $this->kyc_notes,
                'status' => $this->status?->value === FundraiserStatus::PENDING_VERIFICATION->value ? FundraiserStatus::Pending->value : $this->status?->value,
            ]),
        ];
    }
}
