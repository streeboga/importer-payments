<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Setting;

final class SettingRepository
{
    public const int DEFAULT_CNY_RUB_RATE_KOPECKS = 1150;

    public function current(): Setting
    {
        $setting = Setting::query()->first();

        if ($setting instanceof Setting) {
            return $setting;
        }

        Setting::query()->create([
            'cny_rub_rate_kopecks' => self::DEFAULT_CNY_RUB_RATE_KOPECKS,
        ]);

        return Setting::query()->firstOrFail();
    }

    public function updateCnyRubRate(int $rateKopecks): Setting
    {
        $setting = $this->current();
        $setting->forceFill(['cny_rub_rate_kopecks' => $rateKopecks])->save();

        return Setting::query()->findOrFail($setting->id);
    }
}
