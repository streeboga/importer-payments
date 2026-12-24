<?php

namespace App\Events;

use App\Models\Deal;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ExporterPaid
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Deal $deal) {}
}
