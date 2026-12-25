<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Events\ExporterPaid;
use App\Models\BankTransfer;
use App\Models\Payment;
use App\Repositories\DealRepository;
use App\Repositories\ExporterRepository;
use App\Repositories\PaymentAttemptRepository;
use App\Repositories\PaymentRepository;
use App\Services\FakeBankClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SendExporterPayment implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public function __construct(public readonly int $paymentId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function handle(
        FakeBankClient $bank,
        PaymentRepository $payments,
        DealRepository $deals,
        ExporterRepository $exporters,
        PaymentAttemptRepository $attempts,
    ): void {
        $payment = $payments->findWithLock($this->paymentId);

        if ($payment->status === PaymentStatus::Confirmed) {
            return;
        }

        if ($payment->status === PaymentStatus::Unknown) {
            try {
                $transfer = $bank->find($payment->idempotency_key);
            } catch (Throwable $exception) {
                $attempts->record($payment->id, 'unknown', 'bank_unavailable');

                Log::critical('Payment reconciliation failed, bank is unavailable.', [
                    'payment_id' => $payment->id,
                    'idempotency_key' => $payment->idempotency_key,
                    'exception' => $exception::class,
                ]);

                throw $exception;
            }

            // Transfer not at the bank means the original POST never reached it;
            // re-POSTing with the same Idempotency-Key is safe and lets the bank confirm it.
            $transfer ??= $this->transfer($bank, $payment, $payments, $attempts);

            $this->confirm($payment, $transfer, $payments, $deals, $exporters, $attempts);

            return;
        }

        $transfer = $this->transfer($bank, $payment, $payments, $attempts);
        $this->confirm($payment, $transfer, $payments, $deals, $exporters, $attempts);
    }

    private function transfer(
        FakeBankClient $bank,
        Payment $payment,
        PaymentRepository $payments,
        PaymentAttemptRepository $attempts,
    ): BankTransfer {
        try {
            return $bank->transfer(
                $payment->idempotency_key,
                $payment->deal->exporter->bank_account,
                $payment->amount_cny_fen,
            );
        } catch (Throwable $exception) {
            $attempts->record($payment->id, 'unknown', 'bank_result_unknown');
            $payments->updateStatus($payment->id, PaymentStatus::Unknown->value, [
                'error_code' => 'bank_result_unknown',
            ]);

            Log::critical('Payment needs bank reconciliation.', [
                'payment_id' => $payment->id,
                'idempotency_key' => $payment->idempotency_key,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    private function confirm(
        Payment $payment,
        BankTransfer $transfer,
        PaymentRepository $payments,
        DealRepository $deals,
        ExporterRepository $exporters,
        PaymentAttemptRepository $attempts,
    ): void {
        DB::transaction(function () use ($payment, $transfer, $payments, $deals, $exporters, $attempts): void {
            $payments->updateStatus($payment->id, PaymentStatus::Confirmed->value, [
                'bank_transfer_id' => $transfer->id,
                'confirmed_at' => now(),
                'error_code' => null,
            ]);

            $deal = $payment->deal;
            $deals->updateStatus($deal, 'paid');
            $exporters->incrementBalance($deal->exporter_id, $payment->amount_cny_fen);
            $attempts->record($payment->id, 'confirmed');

            ExporterPaid::dispatch($deal->id);
        });
    }
}
