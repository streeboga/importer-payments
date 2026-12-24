<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\BankAccountResource;
use App\Http\Resources\BankTransferResource;
use App\Services\BankDashboardService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BankDashboardController extends Controller
{
    public function __construct(private readonly BankDashboardService $bank) {}

    public function accounts(): AnonymousResourceCollection
    {
        return BankAccountResource::collection($this->bank->accounts());
    }

    public function transactions(): AnonymousResourceCollection
    {
        return BankTransferResource::collection($this->bank->transactions());
    }
}
