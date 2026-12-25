<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Repositories\DealRepository;
use App\Repositories\SettingRepository;

final class DealCreationService
{
    public function __construct(
        private readonly DealRepository $deals,
        private readonly SettingRepository $settings,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Deal
    {
        $rateKopecks = $this->settings->current()->cny_rub_rate_kopecks;
        $amountCnyFen = (int) $attributes['amount_cny_fen'];

        return $this->deals->createPending([
            'importer_id' => (int) $attributes['importer_id'],
            'exporter_id' => (int) $attributes['exporter_id'],
            'amount_cny_fen' => $amountCnyFen,
            'amount_rub_kopeks' => intdiv($amountCnyFen * $rateKopecks + 50, 100),
            'status' => DealStatus::Pending,
        ]);
    }
}
