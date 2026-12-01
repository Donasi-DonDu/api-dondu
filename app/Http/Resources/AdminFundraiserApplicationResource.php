<?php

namespace App\Http\Resources;

use App\Helpers\MaskingHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminFundraiserApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'ktp_number' => MaskingHelper::maskSensitiveNumber($this->ktp_number),
            'has_ktp_document' => ! empty($this->ktp_image_url),
            'identity_data' => $this->identityData(),
            'ocr_status' => $this->ocr_status,
            'ocr_confidence' => $this->ocr_confidence,
            'verification_stage' => $this->verification_stage,
            'face_status' => $this->face_status,
            'face_match_score' => $this->face_match_score,
            'liveness_score' => $this->liveness_score,
            'has_selfie_document' => ! empty($this->selfie_image_path),
            'bank_name' => $this->bank_name,
            'bank_account_number' => MaskingHelper::maskSensitiveNumber($this->bank_account_number),
            'bank_account_name' => $this->bank_account_name,
            'agreed_terms' => $this->agreed_terms,
            'status' => $this->status,
            'admin_notes' => $this->admin_notes,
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
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function identityData(): ?array
    {
        if (! is_array($this->ocr_data)) {
            return null;
        }

        return [
            ...$this->ocr_data,
            'nik' => MaskingHelper::maskSensitiveNumber((string) ($this->ocr_data['nik'] ?? $this->ktp_number)),
        ];
    }
}
