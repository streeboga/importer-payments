<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PaymentAttempt;

final class PaymentAttemptRepository
{
    public function record(int $paymentId, string $result, ?string $errorCode = null): PaymentAttempt
    {
        return PaymentAttempt::query()->create([
            'payment_id' => $paymentId,
            'result' => $result,
            'error_code' => $errorCode,
        ]);
    }
}
