<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Processing = 'processing';
    case Disbursed = 'disbursed';
    case Rejected = 'rejected';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Approved, self::Processing, self::Disbursed, self::Rejected], true),
            self::Approved => in_array($next, [self::Processing, self::Disbursed, self::Rejected], true),
            self::Processing => in_array($next, [self::Disbursed, self::Rejected], true),
            self::Disbursed, self::Rejected => false,
        };
    }
}
