<?php

namespace App\Helpers;

use App\Models\User;

enum UploadType: string
{
    case Avatar = 'avatar';
    case Poster = 'poster';
    case Ktp = 'ktp';
    case Selfie = 'selfie';
    case UsageReport = 'usage_report';
    case TransferProof = 'transfer_proof';
    case ItemImage = 'item_image';

    public function directory(): string
    {
        return match ($this) {
            self::Avatar => 'avatars',
            self::Poster => 'campaign-posters',
            self::Ktp => 'kyc/ktp',
            self::Selfie => 'kyc/selfie',
            self::UsageReport => 'usage-reports',
            self::TransferProof => 'transfer-proofs',
            self::ItemImage => 'item-images',
        };
    }

    public function visibility(): string
    {
        return match ($this) {
            self::Ktp, self::Selfie => 'private',
            self::Avatar, self::Poster, self::ItemImage, self::UsageReport, self::TransferProof => 'public',
        };
    }

    /**
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return match ($this) {
            self::Avatar, self::Poster, self::ItemImage => ['jpg', 'jpeg', 'png', 'webp'],
            self::Ktp, self::UsageReport, self::TransferProof => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
            self::Selfie => ['jpg', 'jpeg', 'png', 'webp'],
        };
    }

    public function maxSizeKb(): int
    {
        return match ($this) {
            self::Avatar, self::Poster, self::Ktp, self::Selfie, self::ItemImage => 2048,
            self::UsageReport, self::TransferProof => 5120,
        };
    }

    public function isAllowedFor(User $user): bool
    {
        return $user->isActive() && match ($this) {
            self::Poster, self::UsageReport => $user->isFundraiser(),
            self::Avatar, self::Ktp, self::Selfie, self::ItemImage => true,
            self::TransferProof => $user->isAdmin(),
        };
    }
}
