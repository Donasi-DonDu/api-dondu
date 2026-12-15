<?php

namespace App\Enums;

enum UsageReportType: string
{
    case MONEY = 'money';

    /**
     * Get the restricted status values for money reports.
     */
    public static function moneyValues(): array
    {
        return [
            self::MONEY->value,
        ];
    }
}
