<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Deal;
use App\Models\Exporter;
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

    /** @return Collection<int, Importer> */
    public function importers(): Collection
    {
        return Importer::query()->orderBy('name')->get();
    }

    /** @return Collection<int, Exporter> */
    public function exporters(): Collection
    {
        return Exporter::query()->orderBy('name')->get();
    }
}
