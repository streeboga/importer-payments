<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Repositories\DealRepository;

final class DealCreationService
{
    public function __construct(private readonly DealRepository $deals) {}

    public function create(array $attributes): Deal
    {
        return $this->deals->createPending([
            'importer_id' => $attributes['importer_id'],
            'exporter_id' => $attributes['exporter_id'],
            'amount_cny_fen' => $attributes['amount_cny_fen'],
            'amount_rub_kopeks' => $attributes['amount_rub_kopeks'],
            'status' => DealStatus::Pending,
        ]);
    }
}
