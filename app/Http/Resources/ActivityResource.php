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
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'deal_id' => $this->payment->deal_id,
            'status' => $this->result,
            'amount_rub_kopeks' => $this->payment->amount_rub_kopeks,
            'amount_cny_fen' => $this->payment->amount_cny_fen,
            'error_code' => $this->error_code,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
