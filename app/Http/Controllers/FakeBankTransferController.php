<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BankTransfer;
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

        $existingTransfer = BankTransfer::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingTransfer !== null && (
            $existingTransfer->account !== $data['account']
            || $existingTransfer->amount_cny_fen !== $data['amount_cny_fen']
        )) {
            return response()->json(['message' => 'Idempotency key parameters differ.'], 409);
        }

        $transfer = $this->bank->transfer(
            $idempotencyKey,
            $data['account'],
            $data['amount_cny_fen'],
        );

        return response()->json([
            'id' => $transfer->id,
            'status' => $transfer->status,
        ], $existingTransfer === null ? 201 : 200);
    }

    public function show(string $idempotencyKey): JsonResponse
    {
        $transfer = BankTransfer::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($transfer === null) {
            return response()->json(['message' => 'Transfer not found.'], 404);
        }

        return response()->json([
            'id' => $transfer->id,
            'status' => $transfer->status,
        ]);
    }
}
