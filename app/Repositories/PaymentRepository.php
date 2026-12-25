<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payment;

final class PaymentRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Payment
    {
        return Payment::query()->create($attributes);
    }

    public function find(int $id): Payment
    {
        return Payment::query()->findOrFail($id);
    }

    public function forDeal(int $dealId): ?Payment
    {
        return Payment::query()->where('deal_id', $dealId)->first();
    }

    public function findWithLock(int $id): Payment
    {
        return Payment::query()
            ->with(['deal.exporter', 'importer'])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    /** @param array<string, mixed> $extra */
    public function updateStatus(int $id, string $status, array $extra = []): void
    {
        Payment::query()->whereKey($id)->update(array_merge(
            ['status' => $status],
            $extra
        ));
    }

    /** @return array<int, int> */
    public function idsByStatus(string $status): array
    {
        return Payment::query()
            ->where('status', $status)
            ->pluck('id')
            ->all();
    }
}
