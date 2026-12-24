<?php

namespace App\Http\Controllers;

use App\Services\FakeBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FakeBankTransferController extends Controller
{
    public function __construct(private readonly FakeBankService $bank) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'account' => ['required', 'string', 'max:255'],
            'amount_cny_fen' => ['required', 'integer', 'min:1'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        abort_if($idempotencyKey === null || $idempotencyKey === '', 400, 'Idempotency-Key is required.');

        $transfer = $this->bank->transfer(
            $idempotencyKey,
            $data['account'],
            $data['amount_cny_fen'],
        );

        return response()->json([
            'id' => $transfer->id,
            'status' => $transfer->status,
        ], 201);
    }
}
