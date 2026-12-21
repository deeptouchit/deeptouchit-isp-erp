<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Automatic = 'automatic';
    case Renewal = 'renewal';
    case Advance = 'advance';
    case Manual = 'manual';
    case Legacy = 'legacy';
}
