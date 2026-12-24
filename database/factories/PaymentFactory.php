<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $deal = Deal::factory()->create();

        return [
            'deal_id' => $deal->id,
            'importer_id' => $deal->importer_id,
            'amount_rub_kopeks' => $deal->amount_rub_kopeks,
            'amount_cny_fen' => $deal->amount_cny_fen,
            'idempotency_key' => 'deal-payment:'.fake()->unique()->uuid(),
            'status' => PaymentStatus::Pending,
        ];
    }
}
