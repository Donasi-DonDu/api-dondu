<?php

namespace App\Enums;

enum UsageReportType: string
{
    case MONEY = 'money';
    case ITEM = 'item';

    /**
     * Get the restricted status values for money reports.
     */
    public static function moneyValues(): array
    {
        return [
            self::MONEY->value,
        ];
    }

    /**
     * Get the restricted status values for item reports.
     */
    public static function itemValues(): array
    {
        return [
            self::ITEM->value,
        ];
    }
}
