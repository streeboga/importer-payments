<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Events\ExporterPaid;
use App\Jobs\SendExporterPayment;
use App\Models\Payment;
use App\Repositories\SettingRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SendExporterPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_confirms_payment_after_bank_transfer(): void
    {
        Http::fake([
            'http://localhost/fake-bank/transfers' => Http::response([
                'id' => 17,
                'status' => 'confirmed',
            ], 201),
        ]);
        Event::fake();
        $payment = Payment::factory()->create();

        $this->app->call([new SendExporterPayment($payment->id), 'handle']);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Confirmed->value,
            'bank_transfer_id' => 17,
        ]);
        $this->assertDatabaseHas('deals', [
            'id' => $payment->deal_id,
            'status' => DealStatus::Paid->value,
        ]);
        $this->assertDatabaseHas('exporters', [
            'id' => $payment->deal->exporter_id,
            'balance_cny_fen' => $payment->amount_cny_fen,
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'payment_id' => $payment->id,
            'result' => 'confirmed',
            'error_code' => null,
        ]);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', $payment->idempotency_key));
        Event::assertDispatched(ExporterPaid::class, fn (ExporterPaid $event): bool => $event->dealId === $payment->deal_id);
    }

    public function test_timeout_marks_payment_unknown_without_retrying_post(): void
    {
        Http::fake([
            'http://localhost/fake-bank/transfers' => Http::failedConnection(),
        ]);
        $payment = Payment::factory()->create();

        try {
            $this->app->call([new SendExporterPayment($payment->id), 'handle']);
        } catch (\Throwable) {
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Unknown->value,
            'error_code' => 'bank_result_unknown',
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'payment_id' => $payment->id,
            'result' => 'unknown',
            'error_code' => 'bank_result_unknown',
        ]);
        Http::assertSentCount(1);
    }

    public function test_unknown_payment_is_confirmed_by_reconciliation(): void
    {
        Http::fake([
            'http://localhost/fake-bank/transfers/*' => Http::response([
                'id' => 18,
                'status' => 'confirmed',
            ]),
        ]);
        $payment = Payment::factory()->create(['status' => PaymentStatus::Unknown]);

        $this->app->call([new SendExporterPayment($payment->id), 'handle']);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Confirmed->value,
            'bank_transfer_id' => 18,
            'error_code' => null,
        ]);
        $this->assertDatabaseHas('exporters', [
            'id' => $payment->deal->exporter_id,
            'balance_cny_fen' => $payment->amount_cny_fen,
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'payment_id' => $payment->id,
            'result' => 'confirmed',
        ]);
        Http::assertSentCount(1);
    }

    public function test_unknown_payment_is_reposted_when_bank_has_no_transfer_yet(): void
    {
        Http::fake([
            'http://localhost/fake-bank/transfers' => Http::response(['id' => 19, 'status' => 'confirmed'], 201),
            'http://localhost/fake-bank/transfers/*' => Http::response(['message' => 'Transfer not found.'], 404),
        ]);
        Event::fake();
        $payment = Payment::factory()->create(['status' => PaymentStatus::Unknown]);

        $this->app->call([new SendExporterPayment($payment->id), 'handle']);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Confirmed->value,
            'bank_transfer_id' => 19,
            'error_code' => null,
        ]);
        $this->assertDatabaseHas('payment_attempts', ['payment_id' => $payment->id, 'result' => 'confirmed']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('Idempotency-Key', $payment->idempotency_key));
        Http::assertSentCount(2);
    }

    public function test_disabled_bank_marks_payment_unknown_without_http_call(): void
    {
        Http::preventStrayRequests();
        app(SettingRepository::class)->setFakeBankEnabled(false);
        $payment = Payment::factory()->create();

        try {
            $this->app->call([new SendExporterPayment($payment->id), 'handle']);
            $this->fail('Expected bank connection exception.');
        } catch (ConnectionException) {
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Unknown->value,
            'error_code' => 'bank_result_unknown',
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'payment_id' => $payment->id,
            'result' => 'unknown',
            'error_code' => 'bank_result_unknown',
        ]);
    }

    public function test_reconciliation_failure_while_bank_is_down_keeps_payment_unknown(): void
    {
        Http::preventStrayRequests();
        app(SettingRepository::class)->setFakeBankEnabled(false);
        $payment = Payment::factory()->create(['status' => PaymentStatus::Unknown]);

        try {
            $this->app->call([new SendExporterPayment($payment->id), 'handle']);
            $this->fail('Expected bank connection exception.');
        } catch (ConnectionException) {
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Unknown->value,
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'payment_id' => $payment->id,
            'result' => 'unknown',
            'error_code' => 'bank_unavailable',
        ]);
    }

    public function test_confirmed_payment_does_not_call_bank(): void
    {
        Http::preventStrayRequests();
        $payment = Payment::factory()->create([
            'status' => PaymentStatus::Confirmed,
            'bank_transfer_id' => 'already-sent',
        ]);

        $this->app->call([new SendExporterPayment($payment->id), 'handle']);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Confirmed->value,
        ]);
    }
}
