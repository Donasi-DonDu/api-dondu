<?php

namespace App\Enums;

enum ItemDonationStatus: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Masih Tersedia',
            self::Unavailable => 'Sudah Habis',
        };
    }
}
