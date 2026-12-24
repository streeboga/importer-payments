<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BankTransfer;

final class FakeBankService
{
    public function transfer(
        string $idempotencyKey,
        string $account,
        int $amountCnyFen,
    ): BankTransfer {
        $existingTransfer = BankTransfer::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTransfer !== null) {
            return $existingTransfer;
        }

        return BankTransfer::query()->create([
            'idempotency_key' => $idempotencyKey,
            'account' => $account,
            'amount_cny_fen' => $amountCnyFen,
            'status' => 'confirmed',
        ]);
    }
}
