<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'payment_id' => $this->id,
            'deal_id' => $this->deal_id,
            'status' => $this->status->value,
            'amount_rub_kopeks' => $this->amount_rub_kopeks,
            'amount_cny_fen' => $this->amount_cny_fen,
            'error_code' => $this->error_code,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
