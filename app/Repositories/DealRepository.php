<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Deal;
use App\Models\Payment;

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

    public function updateStatus(Deal $deal, string $status): Deal
    {
        $deal->forceFill(['status' => $status])->save();

        return $deal->refresh();
    }

    public function paymentFor(int $dealId): ?Payment
    {
        return Payment::query()->where('deal_id', $dealId)->first();
    }
}
