<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case DRAFT = 'draft';
    case PENDING_VERIFICATION = 'pending_verification';
    case REVISION_NEEDED = 'revision_needed';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case DEACTIVATED = 'deactivated';
    case REJECTED = 'rejected';
}
