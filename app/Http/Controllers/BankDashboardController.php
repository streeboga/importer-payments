<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TopUpBankAccountRequest;
use App\Http\Resources\BankAccountResource;
use App\Services\BankAccountTopUpService;
use Illuminate\Http\JsonResponse;

final class BankDashboardController extends Controller
{
    public function __construct(private readonly BankAccountTopUpService $accounts) {}

    public function topUp(TopUpBankAccountRequest $request, int $exporter): JsonResponse
    {
        return (new BankAccountResource($this->accounts->topUp($exporter, $request->validated('amount_cny_fen'))))->response();
    }
}
