<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientFunds;
use App\Exceptions\PaymentAlreadyStarted;
use App\Jobs\SendExporterPayment;
use App\Models\Deal;
use App\Models\Payment;
use App\Repositories\DealRepository;
use App\Repositories\ImporterRepository;
use App\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;

final class PaymentService
{
    public function __construct(
        private readonly DealRepository $deals,
        private readonly ImporterRepository $importers,
        private readonly PaymentRepository $payments,
    ) {}

    public function start(Deal $deal, ?string $idempotencyKey = null): ?Payment
    {
        $payment = DB::transaction(function () use ($deal, $idempotencyKey): ?Payment {
            $deal = $this->deals->findWithLock($deal->id);

            if ($deal->status === DealStatus::Paid) {
                return null;
            }

            if ($deal->status !== DealStatus::Pending) {
                $existingPayment = $this->payments->forDeal($deal->id);

                if ($existingPayment !== null && ($idempotencyKey === null || $existingPayment->idempotency_key === $idempotencyKey)) {
                    return $existingPayment;
                }

                throw new PaymentAlreadyStarted;
            }

            $importer = $deal->importer;

            $debited = $this->importers->debitBalance(
                $importer->id,
                $deal->amount_rub_kopeks,
            );

            if ($debited !== 1) {
                throw new InsufficientFunds;
            }

            $payment = $this->payments->create([
                'deal_id' => $deal->id,
                'importer_id' => $importer->id,
                'amount_rub_kopeks' => $deal->amount_rub_kopeks,
                'amount_cny_fen' => $deal->amount_cny_fen,
                'idempotency_key' => $idempotencyKey ?? 'deal-payment:'.$deal->id,
                'status' => PaymentStatus::Pending,
            ]);

            $this->deals->updateStatus($deal, DealStatus::Processing->value);

            return $payment;
        });

        if ($payment !== null) {
            SendExporterPayment::dispatch($payment->id)->afterCommit();
        }

        return $payment;
    }
}
