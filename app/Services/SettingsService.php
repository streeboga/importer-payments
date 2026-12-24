<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Repositories\SettingRepository;

final class SettingsService
{
    public function __construct(private readonly SettingRepository $settings) {}

    public function show(): Setting
    {
        return $this->settings->current();
    }

    public function updateExchangeRate(int $rateKopecks): Setting
    {
        return $this->settings->updateCnyRubRate($rateKopecks);
    }
}
