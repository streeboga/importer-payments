<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\PaymentResource;
use App\Services\PaymentStatusService;

final class PaymentStatusController extends Controller
{
    public function __construct(private readonly PaymentStatusService $payments) {}

    public function __invoke(int $payment): PaymentResource
    {
        return new PaymentResource($this->payments->find($payment));
    }
}
