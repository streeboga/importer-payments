<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Exporter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Exporter> */
class ExporterFactory extends Factory
{
    protected $model = Exporter::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'bank_account' => 'CNY-'.fake()->unique()->numerify('##########'),
            'balance_cny_fen' => 0,
        ];
    }
}
