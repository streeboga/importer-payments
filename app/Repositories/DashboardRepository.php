<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Deal;
use App\Models\Importer;
use App\Models\Payment;
use Illuminate\Support\Collection;

final class DashboardRepository
{
    public function importer(): Importer
    {
        return Importer::query()->withSum('deals', 'amount_rub_kopeks')->firstOrFail();
    }

    /** @return Collection<int, Deal> */
    public function deals(): Collection
    {
        return Deal::query()->with(['exporter', 'payment'])->latest()->limit(50)->get();
    }

    public function paymentsCount(): int
    {
        return Payment::query()->count();
    }
}
