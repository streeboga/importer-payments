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
        return $this->saveValues(['cny_rub_rate_kopecks' => $rateKopecks]);
    }

    public function setFakeBankEnabled(bool $enabled): Setting
    {
        return $this->saveValues(['fake_bank_enabled' => $enabled]);
    }

    /** @param array<string, mixed> $attributes */
    private function saveValues(array $attributes): Setting
    {
        $setting = $this->current();
        $setting->forceFill($attributes)->save();

        return Setting::query()->findOrFail($setting->id);
    }
}
