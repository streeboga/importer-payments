<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Exporter;
use App\Repositories\BankDashboardRepository;

final class BankAccountTopUpService
{
    public function __construct(private readonly BankDashboardRepository $accounts) {}

    public function topUp(int $exporterId, int $amount): Exporter
    {
        return $this->accounts->incrementBalance($exporterId, $amount);
    }
}
