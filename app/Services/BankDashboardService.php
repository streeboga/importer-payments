<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BankDashboardRepository;

final class BankDashboardService
{
    public function __construct(private readonly BankDashboardRepository $bank) {}

    public function accounts(): mixed
    {
        return $this->bank->accounts();
    }

    public function transactions(): mixed
    {
        return $this->bank->transactions();
    }
}
