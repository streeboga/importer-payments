<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Importer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Importer> */
class ImporterFactory extends Factory
{
    protected $model = Importer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'balance_rub_kopeks' => 100_000_00,
        ];
    }
}
