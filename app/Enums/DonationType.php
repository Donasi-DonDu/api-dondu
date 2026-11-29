<?php

namespace App\Enums;

enum DonationType: string
{
    case MONEY = 'money';
    case ITEM = 'item';
    case BOTH = 'both';
}
