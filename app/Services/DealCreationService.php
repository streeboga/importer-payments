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

        return $this->deals->createPending([
            'importer_id' => $attributes['importer_id'],
            'exporter_id' => $attributes['exporter_id'],
            'amount_cny_fen' => $attributes['amount_cny_fen'],
            'amount_rub_kopeks' => intdiv($attributes['amount_cny_fen'] * $rateKopecks + 50, 100),
            'status' => DealStatus::Pending,
        ]);
    }
}
