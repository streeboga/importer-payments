<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\ActivityResource;
use App\Services\ActivityService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ActivityController extends Controller
{
    public function __construct(private readonly ActivityService $activity) {}

    public function __invoke(): AnonymousResourceCollection
    {
        return ActivityResource::collection($this->activity->attempts());
    }
}
