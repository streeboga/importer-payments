<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Jobs\SendExporterPayment;
use App\Models\BankTransfer;
use App\Models\Deal;
use App\Models\Importer;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_kpis_and_deals(): void
    {
        $deal = Deal::factory()->create(['status' => DealStatus::Processing]);
        Payment::factory()->create(['deal_id' => $deal->id, 'importer_id' => $deal->importer_id]);

        $response = $this->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJsonFragment(['id' => $deal->id])
            ->assertJsonPath('data.deals.0.exporter.bank_account', $deal->exporter->bank_account)
            ->assertJsonStructure(['data' => ['balance_rub_kopeks', 'deals', 'payments_count']]);
    }

    public function test_payment_status_endpoint_returns_whitelisted_data(): void
    {
        $payment = Payment::factory()->create(['status' => PaymentStatus::Confirmed]);

        $this->getJson('/api/payments/'.$payment->id)
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.status', PaymentStatus::Confirmed->value)
            ->assertJsonMissing(['idempotency_key' => $payment->idempotency_key]);
    }

    public function test_bank_endpoints_and_activity_return_public_data(): void
    {
        $payment = Payment::factory()->create();
        $transfer = BankTransfer::factory()->create();
        $attempt = PaymentAttempt::query()->create([
            'payment_id' => $payment->id,
            'result' => 'unknown',
            'error_code' => 'bank_result_unknown',
        ]);
        $account = $payment->deal->exporter->bank_account;

        $this->getJson('/api/bank/accounts')
            ->assertOk()
            ->assertJsonPath('data.0.account', $account);

        $this->getJson('/api/bank/transactions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transfer->id)
            ->assertJsonMissing(['idempotency_key' => $transfer->idempotency_key]);

        $this->getJson('/api/activity')
            ->assertOk()
            ->assertJsonPath('data.0.id', $attempt->id)
            ->assertJsonPath('data.0.payment_id', $payment->id)
            ->assertJsonPath('data.0.deal_id', $payment->deal_id)
            ->assertJsonPath('data.0.status', 'unknown')
            ->assertJsonPath('data.0.error_code', 'bank_result_unknown')
            ->assertJsonPath('data.0.amount_cny_fen', $payment->amount_cny_fen)
            ->assertJsonMissing(['idempotency_key' => $payment->idempotency_key]);
    }

    public function test_payment_start_reuses_payment_for_same_idempotency_key(): void
    {
        Queue::fake();
        $deal = Deal::factory()->create();
        $headers = ['Idempotency-Key' => 'dashboard-attempt-1'];

        $first = $this->withHeaders($headers)->postJson('/deals/'.$deal->id.'/pay');
        $second = $this->withHeaders($headers)->postJson('/deals/'.$deal->id.'/pay');

        $first->assertAccepted();
        $second->assertAccepted()->assertJsonPath('payment_id', $first->json('payment_id'));
        Queue::assertPushed(SendExporterPayment::class, 2);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_payment_returns_422_when_importer_balance_is_insufficient(): void
    {
        Queue::fake();
        $importer = Importer::factory()->create(['balance_rub_kopeks' => 100]);
        $deal = Deal::factory()->create(['importer_id' => $importer->id, 'amount_rub_kopeks' => 7_500]);

        $this->postJson('/deals/'.$deal->id.'/pay')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Недостаточно средств на балансе импортёра.');
        $this->assertDatabaseHas('importers', ['id' => $importer->id, 'balance_rub_kopeks' => 100]);
        $this->assertDatabaseCount('payments', 0);
        Queue::assertNothingPushed();
    }

    public function test_payment_returns_409_when_payment_is_already_processing(): void
    {
        Queue::fake();
        $deal = Deal::factory()->create();
        $this->withHeaders(['Idempotency-Key' => 'first'])->postJson('/deals/'.$deal->id.'/pay')->assertAccepted();

        $this->withHeaders(['Idempotency-Key' => 'second'])->postJson('/deals/'.$deal->id.'/pay')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Оплата по этой сделке уже запущена.');
    }

    public function test_payment_endpoint_returns_not_found_for_unknown_payment(): void
    {
        $this->getJson('/api/payments/999')->assertNotFound();
    }
}
