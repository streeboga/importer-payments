<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Importer;

final class ImporterRepository
{
    public function debitBalance(int $importerId, int $amount): int
    {
        return Importer::query()
            ->whereKey($importerId)
            ->where('balance_rub_kopeks', '>=', $amount)
            ->decrement('balance_rub_kopeks', $amount);
    }

    public function lockById(int $id): Importer
    {
        return Importer::query()->lockForUpdate()->findOrFail($id);
    }
}
