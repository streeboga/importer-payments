<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Models\Exporter;
use App\Models\Importer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_pending_deal_priced_at_the_current_exchange_rate(): void
    {
        $importer = Importer::factory()->create();
        $exporter = Exporter::factory()->create();

        $response = $this->postJson('/api/deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'amount_cny_fen' => 100_00,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', DealStatus::Pending->value)
            ->assertJsonPath('data.importer.id', $importer->id)
            ->assertJsonPath('data.exporter.id', $exporter->id)
            ->assertJsonPath('data.amount_cny_fen', 100_00)
            ->assertJsonPath('data.amount_rub_kopeks', 115_000);
        $this->assertDatabaseHas('deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'status' => DealStatus::Pending->value,
            'amount_rub_kopeks' => 115_000,
        ]);
    }

    public function test_it_rejects_invalid_deal_amounts(): void
    {
        $payload = [
            'importer_id' => Importer::factory()->create()->id,
            'exporter_id' => Exporter::factory()->create()->id,
            'amount_cny_fen' => 0,
        ];

        $this->postJson('/api/deals', $payload)->assertUnprocessable();
        $this->postJson('/api/deals', [
            ...$payload,
            'amount_cny_fen' => 100_000_000_001,
        ])->assertUnprocessable();
        $this->postJson('/api/deals', [
            'importer_id' => $payload['importer_id'],
            'exporter_id' => 999_999,
            'amount_cny_fen' => 100_00,
        ])->assertUnprocessable();
    }

    public function test_deal_status_balance_and_rub_amount_fields_are_not_accepted(): void
    {
        $importer = Importer::factory()->create();
        $exporter = Exporter::factory()->create();

        $response = $this->postJson('/api/deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'amount_cny_fen' => 100_00,
            'amount_rub_kopeks' => 1,
            'status' => DealStatus::Paid->value,
            'balance_rub_kopeks' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', DealStatus::Pending->value)
            ->assertJsonPath('data.amount_rub_kopeks', 115_000);
    }

    public function test_exchange_rate_is_exposed_and_updates(): void
    {
        Importer::factory()->create();

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.cny_rub_rate_kopecks', 1150);

        $this->patchJson('/api/settings/exchange-rate', ['cny_rub_rate_kopecks' => 1250])
            ->assertOk()
            ->assertJsonPath('data.cny_rub_rate_kopecks', 1250);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.cny_rub_rate_kopecks', 1250);
    }

    public function test_new_deal_uses_the_updated_exchange_rate(): void
    {
        $this->patchJson('/api/settings/exchange-rate', ['cny_rub_rate_kopecks' => 1250])->assertOk();

        $this->postJson('/api/deals', [
            'importer_id' => Importer::factory()->create()->id,
            'exporter_id' => Exporter::factory()->create()->id,
            'amount_cny_fen' => 100_00,
        ])->assertCreated()->assertJsonPath('data.amount_rub_kopeks', 125_000);
    }

    public function test_it_rejects_invalid_exchange_rate(): void
    {
        $this->patchJson('/api/settings/exchange-rate', ['cny_rub_rate_kopecks' => 0])->assertUnprocessable();
        $this->patchJson('/api/settings/exchange-rate', ['cny_rub_rate_kopecks' => 10_000_001])->assertUnprocessable();
        $this->patchJson('/api/settings/exchange-rate', [])->assertUnprocessable();
    }

    public function test_it_tops_up_only_the_selected_bank_account(): void
    {
        $exporter = Exporter::factory()->create(['balance_cny_fen' => 100]);
        $other = Exporter::factory()->create(['balance_cny_fen' => 200]);

        $this->postJson('/api/bank/accounts/'.$exporter->id.'/top-up', [
            'amount_cny_fen' => 50_00,
        ])->assertOk()
            ->assertJsonPath('data.balance_cny_fen', 5_100);

        $this->assertDatabaseHas('exporters', ['id' => $other->id, 'balance_cny_fen' => 200]);
    }

    public function test_it_rejects_invalid_top_up_amounts(): void
    {
        $exporter = Exporter::factory()->create();

        $this->postJson('/api/bank/accounts/'.$exporter->id.'/top-up', [
            'amount_cny_fen' => 0,
        ])->assertUnprocessable();
        $this->postJson('/api/bank/accounts/'.$exporter->id.'/top-up', [
            'amount_cny_fen' => 100_000_000_001,
        ])->assertUnprocessable();
    }
}
