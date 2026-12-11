<?php

namespace App\Enums;

enum MedicineType: string
{
    case Otc = 'otc';
    case LimitedOtc = 'limited_otc';
    case VitaminSupplement = 'vitamin_supplement';
    case FirstAid = 'first_aid';

    public function label(): string
    {
        return match ($this) {
            self::Otc => 'Obat Bebas',
            self::LimitedOtc => 'Obat Bebas Terbatas',
            self::VitaminSupplement => 'Vitamin & Suplemen',
            self::FirstAid => 'P3K & Perlengkapan Medis Ringan',
        };
    }
}
