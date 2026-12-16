<?php

namespace App\Helpers;

use App\Models\User;

enum UploadType: string
{
    case Avatar = 'avatar';
    case Poster = 'poster';
    case UsageReport = 'usage_report';
    case TransferProof = 'transfer_proof';
    case ItemImage = 'item_image';

    public function directory(): string
    {
        return match ($this) {
            self::Avatar => 'avatars',
            self::Poster => 'campaign-posters',
            self::UsageReport => 'usage-reports',
            self::TransferProof => 'transfer-proofs',
            self::ItemImage => 'item-images',
        };
    }

    public function visibility(): string
    {
        return 'public';
    }

    public function allowedExtensions(): array
    {
        return match ($this) {
            self::Avatar, self::Poster, self::ItemImage => ['jpg', 'jpeg', 'png', 'webp'],
            self::UsageReport, self::TransferProof => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        };
    }

    public function maxSizeKb(): int
    {
        return 5120;
    }

    public function isAllowedFor(User $user): bool
    {
        return $user->isActive() && match ($this) {
            self::Poster, self::UsageReport => $user->isFundraiser(),
            self::Avatar, self::ItemImage => true,
            self::TransferProof => $user->isAdmin(),
        };
    }
}
