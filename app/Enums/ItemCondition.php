<?php

namespace App\Enums;

enum ItemCondition: string
{
    case New = 'new';
    case GoodUsed = 'good_used';
    case Sealed = 'sealed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::GoodUsed => 'Layak Pakai',
            self::Sealed => 'Tersegel',
        };
    }
}
