<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTransfer;
use App\Models\Exporter;
use Illuminate\Database\Eloquent\Collection;

final class BankDashboardRepository
{
    public function accounts(): Collection
    {
        return Exporter::query()->orderBy('name')->get();
    }

    public function transactions(): Collection
    {
        return BankTransfer::query()->latest()->limit(50)->get();
    }

    public function incrementBalance(int $exporterId, int $amount): Exporter
    {
        Exporter::query()->whereKey($exporterId)->increment('balance_cny_fen', $amount);

        return Exporter::query()->findOrFail($exporterId);
    }
}
