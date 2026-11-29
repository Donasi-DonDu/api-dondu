<?php

namespace App\Enums;

enum ItemCondition: string
{
    case New = 'new';
    case GoodUsed = 'good_used';
    case Sealed = 'sealed';
}
