<?php

namespace App\Helpers;

class MaskingHelper
{
    public static function maskSensitiveNumber(?string $value, int $visibleEnd = 4): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $length = strlen($value);

        if ($length <= $visibleEnd) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - $visibleEnd).substr($value, -$visibleEnd);
    }
}
