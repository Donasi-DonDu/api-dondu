<?php

namespace App\Http\Resources;

use App\Helpers\MaskingHelper;
use App\Models\FundraiserApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundraiserVerificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof FundraiserApplication) {
            return [
                'id' => $this->id,
                'full_name' => $this->full_name,
                'nik' => MaskingHelper::maskSensitiveNumber($this->nik),
                'status' => $this->status?->value === 'pending_verification' ? 'pending' : $this->status?->value,
                'extracted_nik' => MaskingHelper::maskSensitiveNumber($this->extracted_nik),
                'face_detected_in_ktp' => $this->face_detected_in_ktp,
                'face_detected_in_selfie' => $this->face_detected_in_selfie,
                'face_similarity_score' => $this->face_similarity_score,
                'face_matched' => $this->face_matched,
                'kyc_notes' => $this->kyc_notes,
                'rejection_reason' => $this->rejection_reason,
                'reviewed_at' => $this->reviewed_at?->toISOString(),
                'created_at' => $this->created_at?->toISOString(),
            ];
        }

        return [
            'fundraiser_status' => $this['user']->fundraiser_status,
            'application' => $this['application']
                ? new FundraiserApplicationResource($this['application'])
                : null,
        ];
    }
}
