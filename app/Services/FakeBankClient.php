<?php

namespace App\Services;

use App\Models\BankTransfer;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class FakeBankClient
{
    public function transfer(string $key, string $account, int $amountCnyFen): BankTransfer
    {
        $response = $this->http()->withHeaders([
            'Idempotency-Key' => $key,
        ])->post('/fake-bank/transfers', [
            'account' => $account,
            'amount_cny_fen' => $amountCnyFen,
        ])->throw();

        return new BankTransfer($response->json());
    }

    public function find(string $key): ?BankTransfer
    {
        $response = $this->http()->get('/fake-bank/transfers/'.rawurlencode($key));

        if ($response->status() === 404) {
            return null;
        }

        $response->throw();

        return new BankTransfer($response->json());
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.fake_bank.url'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10);
    }
}
