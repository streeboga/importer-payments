<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepository;

final class DashboardService
{
    public function __construct(private readonly DashboardRepository $dashboard) {}

    public function show(): array
    {
        return [
            'balance_rub_kopeks' => $this->dashboard->importer()->balance_rub_kopeks,
            'payments_count' => $this->dashboard->paymentsCount(),
            'deals' => $this->dashboard->deals(),
            'importers' => $this->dashboard->importers(),
            'exporters' => $this->dashboard->exporters(),
        ];
    }
}
