<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'balance_rub_kopeks' => $this->resource['balance_rub_kopeks'],
            'payments_count' => $this->resource['payments_count'],
            'cny_rub_rate_kopecks' => $this->resource['cny_rub_rate_kopecks'],
            'fake_bank_enabled' => $this->resource['fake_bank_enabled'],
            'deals' => collect($this->resource['deals'])->map(fn ($deal): array => [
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
            'importers' => collect($this->resource['importers'])->map(fn ($item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'balance_rub_kopeks' => $item->balance_rub_kopeks,
            ])->values()->all(),
            'exporters' => collect($this->resource['exporters'])->map(fn ($item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'bank_account' => $item->bank_account,
                'balance_cny_fen' => $item->balance_cny_fen,
            ])->values()->all(),
        ];
    }
}
