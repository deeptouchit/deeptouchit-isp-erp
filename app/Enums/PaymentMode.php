<?php

namespace App\Enums;

enum PaymentMode: string
{
    case Current = 'current';
    case Full = 'full';
    case Renewal = 'renewal';
    case Advance = 'advance';
    case Partial = 'partial';
}
