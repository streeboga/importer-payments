<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount_cny_fen' => $this->amount_cny_fen,
            'amount_rub_kopeks' => $this->amount_rub_kopeks,
            'status' => $this->status->value,
            'importer' => ['id' => $this->importer->id, 'name' => $this->importer->name],
            'exporter' => [
                'id' => $this->exporter->id,
                'name' => $this->exporter->name,
                'bank_account' => $this->exporter->bank_account,
            ],
            'payment_id' => $this->payment?->id,
        ];
    }
}
