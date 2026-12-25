<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepository;
use App\Repositories\SettingRepository;

final class DashboardService
{
    public function __construct(
        private readonly DashboardRepository $dashboard,
        private readonly SettingRepository $settings,
    ) {}

    /** @return array<string, mixed> */
    public function show(): array
    {
        return [
            'balance_rub_kopeks' => $this->dashboard->importer()->balance_rub_kopeks,
            'payments_count' => $this->dashboard->paymentsCount(),
            'deals' => $this->dashboard->deals(),
            'importers' => $this->dashboard->importers(),
            'exporters' => $this->dashboard->exporters(),
            'cny_rub_rate_kopecks' => $this->settings->current()->cny_rub_rate_kopecks,
            'fake_bank_enabled' => $this->settings->current()->fake_bank_enabled,
        ];
    }
}
