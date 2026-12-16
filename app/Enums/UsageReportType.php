<?php

namespace App\Enums;

enum UsageReportType: string
{
    case MONEY = 'money';

    public static function moneyValues(): array
    {
        return [
            self::MONEY->value,
        ];
    }
}
