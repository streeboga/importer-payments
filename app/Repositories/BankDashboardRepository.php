<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Exporter;

final class BankDashboardRepository
{
    public function incrementBalance(int $exporterId, int $amount): Exporter
    {
        Exporter::query()->whereKey($exporterId)->increment('balance_cny_fen', $amount);

        return Exporter::query()->findOrFail($exporterId);
    }
}
