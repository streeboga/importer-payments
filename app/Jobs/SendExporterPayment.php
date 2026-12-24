<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Events\ExporterPaid;
use App\Models\BankTransfer;
use App\Models\Payment;
use App\Repositories\DealRepository;
use App\Repositories\ExporterRepository;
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

    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function handle(
        FakeBankClient $bank,
        PaymentRepository $payments,
        DealRepository $deals,
        ExporterRepository $exporters,
    ): void {
        $payment = $payments->findWithLock($this->paymentId);

        if ($payment->status === PaymentStatus::Confirmed) {
            return;
        }

        if ($payment->status === PaymentStatus::Unknown) {
            $transfer = $bank->find($payment->idempotency_key);

            if ($transfer === null) {
                Log::critical('Payment still needs bank reconciliation.', [
                    'payment_id' => $payment->id,
                    'idempotency_key' => $payment->idempotency_key,
                ]);

                return;
            }

            $this->confirm($payment, $transfer, $payments, $deals, $exporters);

            return;
        }

        try {
            $transfer = $bank->transfer(
                $payment->idempotency_key,
                $payment->deal->exporter->bank_account,
                $payment->amount_cny_fen,
            );
        } catch (Throwable $exception) {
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

        $this->confirm($payment, $transfer, $payments, $deals, $exporters);
    }

    private function confirm(
        Payment $payment,
        BankTransfer $transfer,
        PaymentRepository $payments,
        DealRepository $deals,
        ExporterRepository $exporters,
    ): void {
        DB::transaction(function () use ($payment, $transfer, $payments, $deals, $exporters): void {
            $payments->updateStatus($payment->id, PaymentStatus::Confirmed->value, [
                'bank_transfer_id' => $transfer->id,
                'confirmed_at' => now(),
                'error_code' => null,
            ]);

            $deal = $payment->deal;
            $deals->updateStatus($deal, 'paid');
            $exporters->incrementBalance($deal->exporter_id, $payment->amount_cny_fen);

            ExporterPaid::dispatch($deal->id);
        });
    }
}
