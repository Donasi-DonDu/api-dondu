<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function __construct(User $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $application = $this->approvedApplication();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'avatar' => $this->avatarUrl(),
            'role' => $this->role,
            'fundraiser_status' => $this->fundraiser_status,
            'account_status' => $this->account_status,
            'is_google_account' => $this->google_id !== null,
            'verified_identity' => $this->verifiedIdentity($application),
            'bank_account' => $application !== null ? (new BankAccountResource($application))->resolve() : null,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function approvedApplication(): ?FundraiserApplication
    {
        if (! $this->relationLoaded('approvedFundraiserApplication')) {
            return null;
        }

        return $this->approvedFundraiserApplication;
    }

    private function verifiedIdentity(?FundraiserApplication $application): ?array
    {
        if ($application === null) {
            return null;
        }

        return [
            'full_name' => $application->full_name,
            'nik_masked' => $this->maskNik($application->ktp_number ?? $application->nik),
            'birth_place' => $application->birth_place,
            'birth_date' => $application->birth_date?->toDateString(),
            'registration_number' => $application->application_number,
        ];
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        if (strlen($nik) <= 8) {
            return str_repeat('*', strlen($nik));
        }

        return substr($nik, 0, 4).'********'.substr($nik, -4);
    }

    private function avatarUrl(): ?string
    {
        if (empty($this->avatar) || preg_match('/^https?:\/\//i', $this->avatar) === 1) {
            return $this->avatar;
        }

        return app(FileStorageInterface::class)->url($this->avatar, 'public');
    }
}
