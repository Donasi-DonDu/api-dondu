<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case PENDING = 'pending';
    case DISBURSED = 'disbursed';
    case REJECTED = 'rejected';
}
