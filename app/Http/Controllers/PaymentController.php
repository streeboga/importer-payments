<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function __invoke(Request $request, Deal $deal): JsonResponse
    {
        $payment = $this->payments->start($deal, $request->header('Idempotency-Key'));

        return response()->json([
            'payment_id' => $payment?->id,
            'status' => $payment === null ? 'already_paid' : 'accepted',
        ], 202);
    }
}
