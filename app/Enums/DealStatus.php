<?php

declare(strict_types=1);

namespace App\Enums;

enum DealStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
}
