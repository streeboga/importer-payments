<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\Exporter;
use App\Models\Importer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Deal> */
class DealFactory extends Factory
{
    protected $model = Deal::class;

    public function definition(): array
    {
        return [
            'importer_id' => Importer::factory(),
            'exporter_id' => Exporter::factory(),
            'amount_cny_fen' => 100_00,
            'amount_rub_kopeks' => 7_500_00,
            'status' => DealStatus::Pending,
        ];
    }
}
