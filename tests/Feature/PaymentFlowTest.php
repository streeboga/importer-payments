<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_deal_has_fixed_amounts_and_relationships(): void
    {
        $deal = Deal::factory()->create();

        $this->assertSame(DealStatus::Pending, $deal->status);
        $this->assertSame(7_500_00, $deal->amount_rub_kopeks);
        $this->assertSame(100_00, $deal->amount_cny_fen);
        $this->assertSame($deal->importer_id, $deal->importer->id);
        $this->assertSame($deal->exporter_id, $deal->exporter->id);
    }

    public function test_payment_status_is_cast_to_enum(): void
    {
        $payment = Payment::factory()->create();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
    }
}
