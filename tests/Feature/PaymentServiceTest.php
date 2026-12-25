<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Exceptions\InsufficientFunds;
use App\Jobs\SendExporterPayment;
use App\Models\Deal;
use App\Models\Importer;
use App\Repositories\SettingRepository;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_reserves_balance_and_queues_payment_after_commit(): void
    {
        Queue::fake();
        $importer = Importer::factory()->create(['balance_rub_kopeks' => 10_000]);
        $deal = Deal::factory()->create([
            'importer_id' => $importer->id,
            'amount_rub_kopeks' => 7_500,
        ]);

        $payment = app(PaymentService::class)->start($deal);

        $this->assertNotNull($payment);
        $this->assertDatabaseHas('importers', [
            'id' => $importer->id,
            'balance_rub_kopeks' => 2_500,
        ]);
        $this->assertDatabaseHas('deals', [
            'id' => $deal->id,
            'status' => DealStatus::Processing->value,
        ]);
        Queue::assertPushed(SendExporterPayment::class);
    }

    public function test_start_rejects_insufficient_balance_without_changes(): void
    {
        Queue::fake();
        $importer = Importer::factory()->create(['balance_rub_kopeks' => 100]);
        $deal = Deal::factory()->create([
            'importer_id' => $importer->id,
            'amount_rub_kopeks' => 7_500,
        ]);

        $this->expectException(InsufficientFunds::class);

        app(PaymentService::class)->start($deal);

        $this->assertDatabaseHas('importers', [
            'id' => $importer->id,
            'balance_rub_kopeks' => 100,
        ]);
    }

    public function test_starting_a_paid_deal_is_idempotent(): void
    {
        Queue::fake();
        $deal = Deal::factory()->create(['status' => DealStatus::Paid]);

        $this->assertNull(app(PaymentService::class)->start($deal));
        Queue::assertNothingPushed();
    }

    public function test_payment_uses_amounts_stored_on_the_deal_regardless_of_the_current_rate(): void
    {
        Queue::fake();
        $importer = Importer::factory()->create(['balance_rub_kopeks' => 10_000]);
        $deal = Deal::factory()->create([
            'importer_id' => $importer->id,
            'amount_rub_kopeks' => 7_500,
            'amount_cny_fen' => 1_000,
        ]);
        app(SettingRepository::class)->updateCnyRubRate(5_000);

        $payment = app(PaymentService::class)->start($deal);

        $this->assertSame(7_500, $payment?->amount_rub_kopeks);
        $this->assertSame(1_000, $payment?->amount_cny_fen);
        $this->assertDatabaseHas('importers', ['id' => $importer->id, 'balance_rub_kopeks' => 2_500]);
    }
}
