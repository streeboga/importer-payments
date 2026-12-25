<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BankTransfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FakeBankTest extends TestCase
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
        $second->assertOk()->assertJsonPath('id', $first->json('id'));
        $this->assertDatabaseCount('bank_transfers', 1);
    }

    public function test_reusing_a_key_with_different_parameters_is_rejected(): void
    {
        $this->withHeader('Idempotency-Key', 'payment:1')
            ->postJson('/fake-bank/transfers', [
                'account' => 'CNY-123',
                'amount_cny_fen' => 100_00,
            ])
            ->assertCreated();

        $this->withHeader('Idempotency-Key', 'payment:1')
            ->postJson('/fake-bank/transfers', [
                'account' => 'CNY-999',
                'amount_cny_fen' => 100_00,
            ])
            ->assertStatus(409);
    }

    public function test_idempotency_key_is_required(): void
    {
        $this->postJson('/fake-bank/transfers', [
            'account' => 'CNY-123',
            'amount_cny_fen' => 100_00,
        ])->assertBadRequest();
    }

    public function test_transfer_can_be_found_by_idempotency_key(): void
    {
        $transfer = BankTransfer::factory()->create(['idempotency_key' => 'payment:1']);

        $this->getJson('/fake-bank/transfers/payment:1')
            ->assertOk()
            ->assertJsonPath('id', $transfer->id);
    }
}
