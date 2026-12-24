<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

final class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function __invoke(Deal $deal): JsonResponse
    {
        $payment = $this->payments->start($deal);

        return response()->json([
            'payment_id' => $payment?->id,
            'status' => $payment === null ? 'already_paid' : 'accepted',
        ], 202);
    }
}
