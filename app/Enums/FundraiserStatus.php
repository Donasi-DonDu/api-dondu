<?php

namespace App\Enums;

enum FundraiserStatus: string
{
    case NONE = 'none';
    case DRAFT = 'draft';
    case PENDING_VERIFICATION = 'pending_verification';
    case Pending = 'pending';
    case REVISION_NEEDED = 'revision_needed';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
}
