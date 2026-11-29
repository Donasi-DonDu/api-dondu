<?php

namespace App\Enums;

enum ItemClaimStatus: string
{
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case PICKED_UP = 'picked_up';
    case REJECTED = 'rejected';
}
