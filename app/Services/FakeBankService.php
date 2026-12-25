<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BankTransfer;
use App\Repositories\BankTransferRepository;

final class FakeBankService
{
    public function __construct(private readonly BankTransferRepository $transfers) {}

    public function transfer(
        string $idempotencyKey,
        string $account,
        int $amountCnyFen,
    ): BankTransfer {
        $existingTransfer = $this->transfers->findByIdempotencyKey($idempotencyKey);

        if ($existingTransfer !== null) {
            return $existingTransfer;
        }

        return $this->transfers->create([
            'idempotency_key' => $idempotencyKey,
            'account' => $account,
            'amount_cny_fen' => $amountCnyFen,
            'status' => 'confirmed',
        ]);
    }

    public function findByKey(string $key): ?BankTransfer
    {
        return $this->transfers->findByIdempotencyKey($key);
    }
}
