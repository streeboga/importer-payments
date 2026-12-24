<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Unknown = 'unknown';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Refunded = 'refunded';
}
