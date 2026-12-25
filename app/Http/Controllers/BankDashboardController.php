<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TopUpBankAccountRequest;
use App\Http\Resources\BankAccountResource;
use App\Http\Resources\BankTransferResource;
use App\Services\BankAccountTopUpService;
use App\Services\BankDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BankDashboardController extends Controller
{
    public function __construct(
        private readonly BankAccountTopUpService $accounts,
        private readonly BankDashboardService $dashboard,
    ) {}

    public function accounts(): AnonymousResourceCollection
    {
        return BankAccountResource::collection($this->dashboard->accounts());
    }

    public function transactions(): AnonymousResourceCollection
    {
        return BankTransferResource::collection($this->dashboard->transactions());
    }

    public function topUp(TopUpBankAccountRequest $request, int $exporter): JsonResponse
    {
        return (new BankAccountResource($this->accounts->topUp(
            $exporter,
            (int) $request->validated('amount_cny_fen'),
        )))->response();
    }
}
