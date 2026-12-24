<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Payment;
use App\Repositories\PaymentRepository;

final class PaymentStatusService
{
    public function __construct(private readonly PaymentRepository $payments) {}

    public function find(int $id): Payment
    {
        return $this->payments->find($id);
    }
}
