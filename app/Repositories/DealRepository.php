<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Deal;

final class DealRepository
{
    public function createPending(array $attributes): Deal
    {
        return Deal::query()->create($attributes)->load(['importer', 'exporter', 'payment']);
    }
}
