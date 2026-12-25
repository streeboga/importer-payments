<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PaymentAttempt;
use Illuminate\Support\Collection;

final class ActivityRepository
{
    /** @return Collection<int, PaymentAttempt> */
    public function attempts(): Collection
    {
        return PaymentAttempt::query()->with('payment')->latest()->limit(50)->get();
    }
}
