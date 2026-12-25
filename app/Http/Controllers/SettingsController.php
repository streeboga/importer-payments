<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateExchangeRateRequest;
use App\Http\Requests\UpdateFakeBankRequest;
use App\Http\Resources\SettingsResource;
use App\Services\SettingsService;

final class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function show(): SettingsResource
    {
        return new SettingsResource($this->settings->show());
    }

    public function updateExchangeRate(UpdateExchangeRateRequest $request): SettingsResource
    {
        return new SettingsResource($this->settings->updateExchangeRate(
            (int) $request->validated('cny_rub_rate_kopecks'),
        ));
    }

    public function updateFakeBank(UpdateFakeBankRequest $request): SettingsResource
    {
        return new SettingsResource($this->settings->setFakeBankEnabled(
            $request->boolean('enabled'),
        ));
    }
}
