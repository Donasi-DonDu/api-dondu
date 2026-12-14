<?php

namespace App\Enums;

enum ItemAvailabilityType: string
{
    case SingleItem = 'single_item';
    case InStock = 'in_stock';

    public function label(): string
    {
        return match ($this) {
            self::SingleItem => 'Tawarkan sebagai Satu Barang',
            self::InStock => 'Tawarkan sebagai Tersedia',
        };
    }
}
