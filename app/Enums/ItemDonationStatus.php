<?php

namespace App\Enums;

enum ItemDonationStatus: string
{
    case Draft = 'draft';
    case PendingModeration = 'pending_moderation';
    case Available = 'available';
    case Rejected = 'rejected';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingModeration => 'Menunggu Moderasi',
            self::Available => 'Masih Tersedia',
            self::Rejected => 'Ditolak',
            self::Unavailable => 'Sudah Habis',
        };
    }
}
