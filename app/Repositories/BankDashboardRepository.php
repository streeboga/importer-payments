<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTransfer;
use App\Models\Exporter;
use Illuminate\Support\Collection;

final class BankDashboardRepository
{
    /** @return Collection<int, Exporter> */
    public function accounts(): Collection
    {
        return Exporter::query()->select(['id', 'name', 'bank_account'])->latest()->limit(50)->get();
    }

    /** @return Collection<int, BankTransfer> */
    public function transactions(): Collection
    {
        return BankTransfer::query()->latest()->limit(50)->get();
    }
}
