<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BankTransfer;
use App\Repositories\BankTransferRepository;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class FakeBankClient
{
    public function __construct(private readonly BankTransferRepository $transfers) {}

    public function transfer(string $key, string $account, int $amountCnyFen): BankTransfer
    {
        $response = $this->http()->withHeaders([
            'Idempotency-Key' => $key,
        ])->post('/fake-bank/transfers', [
            'account' => $account,
            'amount_cny_fen' => $amountCnyFen,
        ])->throw();

        $transfer = new BankTransfer;
        $transfer->setRawAttributes($response->json());

        return $transfer;
    }

    public function find(string $key): ?BankTransfer
    {
        $response = $this->http()->get('/fake-bank/transfers/'.rawurlencode($key));

        if ($response->status() === 404) {
            return null;
        }

        $response->throw();

        $transfer = new BankTransfer;
        $transfer->setRawAttributes($response->json());

        return $transfer;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.fake_bank.url'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10);
    }
}
