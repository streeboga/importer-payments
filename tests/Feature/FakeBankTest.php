<?php

namespace Tests\Feature;

use App\Models\BankTransfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakeBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_idempotency_key_returns_the_same_transfer(): void
    {
        $payload = [
            'account' => 'CNY-123',
            'amount_cny_fen' => 100_00,
        ];

        $first = $this->withHeader('Idempotency-Key', 'payment:1')
            ->postJson('/fake-bank/transfers', $payload);
        $second = $this->withHeader('Idempotency-Key', 'payment:1')
            ->postJson('/fake-bank/transfers', $payload);

        $first->assertCreated();
        $second->assertCreated()->assertJsonPath('id', $first->json('id'));
        $this->assertDatabaseCount('bank_transfers', 1);
    }

    public function test_idempotency_key_is_required(): void
    {
        $this->postJson('/fake-bank/transfers', [
            'account' => 'CNY-123',
            'amount_cny_fen' => 100_00,
        ])->assertBadRequest();
    }

    public function test_transfer_is_stored_once(): void
    {
        $this->withHeader('Idempotency-Key', 'payment:1')
            ->postJson('/fake-bank/transfers', [
                'account' => 'CNY-123',
                'amount_cny_fen' => 100_00,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('bank_transfers', [
            'idempotency_key' => 'payment:1',
            'account' => 'CNY-123',
            'amount_cny_fen' => 100_00,
        ]);

        $this->assertSame(1, BankTransfer::count());
    }
}
