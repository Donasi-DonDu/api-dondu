<?php

namespace App\Enums;

enum ItemDonationStatus: string
{
    case SCHEDULED = 'scheduled';
    case WAITING_DELIVERY = 'waiting_delivery';
    case RECEIVED = 'received';
    case CANCELLED = 'cancelled';
    case InDistribution = 'in_distribution';
    case Distributed = 'distributed';
}
