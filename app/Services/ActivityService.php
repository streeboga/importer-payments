<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityRepository;

final class ActivityService
{
    public function __construct(private readonly ActivityRepository $activity) {}

    public function attempts(): mixed
    {
        return $this->activity->attempts();
    }
}
