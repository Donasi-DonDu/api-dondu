<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Pending = 'pending';
    case Disbursed = 'disbursed';
    case Rejected = 'rejected';
}
