<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payment;

final class PaymentRepository
{
    public function create(array $attributes): Payment
    {
        return Payment::query()->create($attributes);
    }

    public function findWithLock(int $id): Payment
    {
        return Payment::query()
            ->with(['deal.exporter', 'importer'])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function updateStatus(int $id, string $status, array $extra = []): void
    {
        Payment::query()->whereKey($id)->update(array_merge(
            ['status' => $status],
            $extra
        ));
    }
}
