<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Deal;

final class DealRepository
{
    /** @param array<string, mixed> $attributes */
    public function createPending(array $attributes): Deal
    {
        return Deal::query()->create($attributes)->load(['importer', 'exporter', 'payment']);
    }

    public function findWithLock(int $id): Deal
    {
        return Deal::query()->with('importer')->lockForUpdate()->findOrFail($id);
    }

    public function updateStatus(Deal $deal, string $status): void
    {
        $deal->forceFill(['status' => $status])->save();
    }
}
