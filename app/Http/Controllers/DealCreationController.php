<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreDealRequest;
use App\Http\Resources\DealResource;
use App\Services\DealCreationService;
use Illuminate\Http\JsonResponse;

final class DealCreationController extends Controller
{
    public function __construct(private readonly DealCreationService $deals) {}

    public function __invoke(StoreDealRequest $request): JsonResponse
    {
        return (new DealResource($this->deals->create($request->validated())))->response()->setStatusCode(201);
    }
}
