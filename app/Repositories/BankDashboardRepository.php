<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTransfer;
use App\Models\Exporter;
use Illuminate\Database\Eloquent\Collection;

final class BankDashboardRepository
{
    /** @return Collection<int, Exporter> */
    public function accounts(): Collection
    {
        return Exporter::query()->orderBy('name')->get();
    }

    /** @return Collection<int, BankTransfer> */
    public function transactions(): Collection
    {
        return BankTransfer::query()->latest()->limit(50)->get();
    }
}
