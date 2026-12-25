<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Jobs\SendExporterPayment;
use App\Models\Setting;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;

final class SettingsService
{
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly PaymentRepository $payments,
    ) {}

    public function show(): Setting
    {
        return $this->settings->current();
    }

    public function updateExchangeRate(int $rateKopecks): Setting
    {
        return $this->settings->updateCnyRubRate($rateKopecks);
    }

    public function setFakeBankEnabled(bool $enabled): Setting
    {
        $setting = $this->settings->setFakeBankEnabled($enabled);

        if ($enabled) {
            foreach ($this->payments->idsByStatus(PaymentStatus::Unknown->value) as $paymentId) {
                SendExporterPayment::dispatch($paymentId);
            }
        }

        return $setting;
    }
}
