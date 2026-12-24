<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Payment;
use Illuminate\Support\Collection;

final class ActivityRepository
{
    /** @return Collection<int, Payment> */
    public function payments(): Collection
    {
        return Payment::query()->latest()->limit(50)->get();
    }
}
