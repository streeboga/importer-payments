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
            'deals' => collect($this->resource['deals'])->map(fn ($deal): array => [
                'id' => $deal->id,
                'amount_rub_kopeks' => $deal->amount_rub_kopeks,
                'amount_cny_fen' => $deal->amount_cny_fen,
                'status' => $deal->status->value,
                'exporter' => [
                    'name' => $deal->exporter->name,
                    'bank_account' => $deal->exporter->bank_account,
                ],
                'payment_id' => $deal->payment?->id,
            ])->values()->all(),
        ];
    }
}
