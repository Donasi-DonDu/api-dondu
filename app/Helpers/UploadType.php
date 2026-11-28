<?php

namespace App\Helpers;

use App\Models\User;

enum UploadType: string
{
    case Avatar = 'avatar';
    case CampaignPoster = 'campaign_poster';
    case KycKtp = 'kyc_ktp';
    case UsageReceipt = 'usage_receipt';
    case TransferProof = 'transfer_proof';
    case ItemImage = 'item_image';

    public function directory(): string
    {
        return match ($this) {
            self::Avatar => 'avatars',
            self::CampaignPoster => 'campaign-posters',
            self::KycKtp => 'kyc/ktp',
            self::UsageReceipt => 'usage-receipts',
            self::TransferProof => 'transfer-proofs',
            self::ItemImage => 'item-images',
        };
    }

    public function visibility(): string
    {
        return match ($this) {
            self::Avatar, self::CampaignPoster, self::UsageReceipt, self::ItemImage => 'public',
            self::KycKtp, self::TransferProof => 'private',
        };
    }

    /**
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return match ($this) {
            self::Avatar, self::CampaignPoster, self::ItemImage => ['jpg', 'jpeg', 'png', 'webp'],
            self::KycKtp => ['jpg', 'jpeg', 'png'],
            self::UsageReceipt, self::TransferProof => ['jpg', 'jpeg', 'png', 'pdf'],
        };
    }

    public function maxSizeKb(): int
    {
        return match ($this) {
            self::Avatar, self::CampaignPoster, self::KycKtp, self::ItemImage => 2048,
            self::UsageReceipt, self::TransferProof => 5120,
        };
    }

    public function isAllowedFor(User $user): bool
    {
        return $user->isActive() && match ($this) {
            self::CampaignPoster, self::UsageReceipt => $user->isFundraiser(),
            self::Avatar, self::KycKtp, self::ItemImage => true,
            self::TransferProof => $user->isAdmin(),
        };
    }
}
