<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BankTransfer> */
class BankTransferFactory extends Factory
{
    protected $model = BankTransfer::class;

    public function definition(): array
    {
        return [
            'idempotency_key' => 'bank-transfer:'.fake()->unique()->uuid(),
            'account' => 'CNY-'.fake()->unique()->numerify('##########'),
            'amount_cny_fen' => 100_00,
            'status' => 'confirmed',
        ];
    }
}
