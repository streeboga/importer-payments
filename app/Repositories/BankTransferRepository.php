<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTransfer;

final class BankTransferRepository
{
    public function findByIdempotencyKey(string $key): ?BankTransfer
    {
        return BankTransfer::query()
            ->where('idempotency_key', $key)
            ->first();
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): BankTransfer
    {
        return BankTransfer::query()->create($attributes);
    }
}
