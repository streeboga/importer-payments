<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Models\BankTransfer;
use App\Models\Deal;
use App\Models\Exporter;
use App\Models\Importer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $importer = Importer::factory()->create([
            'name' => 'Demo importer',
            'balance_rub_kopeks' => 1_000_000,
        ]);
        $exporters = [
            Exporter::factory()->create(['balance_cny_fen' => 50_000]),
            Exporter::factory()->create(['balance_cny_fen' => 32_500]),
            Exporter::factory()->create(['balance_cny_fen' => 58_200]),
        ];

        Deal::factory()->create([
            'importer_id' => $importer->id,
            'exporter_id' => $exporters[0]->id,
            'status' => DealStatus::Pending,
            'amount_rub_kopeks' => 115_000,
            'amount_cny_fen' => 10_000,
        ]);
        Deal::factory()->create([
            'importer_id' => $importer->id,
            'exporter_id' => $exporters[1]->id,
            'status' => DealStatus::Pending,
            'amount_rub_kopeks' => 66_700,
            'amount_cny_fen' => 5_800,
        ]);
        $paidDeal = Deal::factory()->create([
            'importer_id' => $importer->id,
            'exporter_id' => $exporters[2]->id,
            'status' => DealStatus::Paid,
            'amount_rub_kopeks' => 94_300,
            'amount_cny_fen' => 8_200,
        ]);

        $payment = $paidDeal->payment()->create([
            'importer_id' => $importer->id,
            'amount_rub_kopeks' => $paidDeal->amount_rub_kopeks,
            'amount_cny_fen' => $paidDeal->amount_cny_fen,
            'idempotency_key' => 'deal-payment:demo-paid',
            'status' => PaymentStatus::Confirmed,
            'bank_transfer_id' => 'demo-transfer-1',
            'confirmed_at' => now(),
        ]);

        BankTransfer::factory()->create([
            'idempotency_key' => $payment->idempotency_key,
            'account' => $exporters[2]->bank_account,
            'amount_cny_fen' => $payment->amount_cny_fen,
            'status' => 'confirmed',
        ]);
    }
}
