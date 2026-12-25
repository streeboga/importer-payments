<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Deal;
use App\Models\Exporter;
use App\Models\Importer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @property array{
 *     balance_rub_kopeks: int,
 *     payments_count: int,
 *     cny_rub_rate_kopecks: int,
 *     fake_bank_enabled: bool,
 *     deals: Collection<int, Deal>,
 *     importers: Collection<int, Importer>,
 *     exporters: Collection<int, Exporter>,
 * } $resource
 */
final class DashboardResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'balance_rub_kopeks' => $this->resource['balance_rub_kopeks'],
            'payments_count' => $this->resource['payments_count'],
            'cny_rub_rate_kopecks' => $this->resource['cny_rub_rate_kopecks'],
            'fake_bank_enabled' => $this->resource['fake_bank_enabled'],
            'deals' => collect($this->resource['deals'])->map(fn (Deal $deal): array => [
                'id' => $deal->id,
                'amount_rub_kopeks' => $deal->amount_rub_kopeks,
                'amount_cny_fen' => $deal->amount_cny_fen,
                'status' => $deal->status->value,
                'exporter' => [
                    'id' => $deal->exporter->id,
                    'name' => $deal->exporter->name,
                    'bank_account' => $deal->exporter->bank_account,
                ],
                'payment_id' => $deal->payment?->id,
            ])->values()->all(),
            'importers' => collect($this->resource['importers'])->map(fn (Importer $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'balance_rub_kopeks' => $item->balance_rub_kopeks,
            ])->values()->all(),
            'exporters' => collect($this->resource['exporters'])->map(fn (Exporter $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'bank_account' => $item->bank_account,
                'balance_cny_fen' => $item->balance_cny_fen,
            ])->values()->all(),
        ];
    }
}
