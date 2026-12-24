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

    public function test_it_creates_a_pending_deal_for_the_selected_parties(): void
    {
        $importer = Importer::factory()->create();
        $exporter = Exporter::factory()->create();

        $response = $this->postJson('/api/deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'amount_cny_fen' => 100_00,
            'amount_rub_kopeks' => 7_500_00,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', DealStatus::Pending->value)
            ->assertJsonPath('data.importer.id', $importer->id)
            ->assertJsonPath('data.exporter.id', $exporter->id);
        $this->assertDatabaseHas('deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'status' => DealStatus::Pending->value,
        ]);
    }

    public function test_it_rejects_invalid_deal_amounts(): void
    {
        $payload = [
            'importer_id' => Importer::factory()->create()->id,
            'exporter_id' => Exporter::factory()->create()->id,
            'amount_cny_fen' => 0,
            'amount_rub_kopeks' => 0,
        ];

        $this->postJson('/api/deals', $payload)->assertUnprocessable();
        $this->postJson('/api/deals', [
            ...$payload,
            'amount_cny_fen' => 100_000_000_001,
            'amount_rub_kopeks' => 100_000_000_001,
        ])->assertUnprocessable();
    }

    public function test_deal_status_and_balance_fields_are_not_accepted(): void
    {
        $importer = Importer::factory()->create();
        $exporter = Exporter::factory()->create();

        $response = $this->postJson('/api/deals', [
            'importer_id' => $importer->id,
            'exporter_id' => $exporter->id,
            'amount_cny_fen' => 100_00,
            'amount_rub_kopeks' => 7_500_00,
            'status' => DealStatus::Paid->value,
            'balance_rub_kopeks' => 1,
        ]);

        $response->assertCreated()->assertJsonPath('data.status', DealStatus::Pending->value);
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
