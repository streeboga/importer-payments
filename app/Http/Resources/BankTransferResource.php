<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\BankTransfer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BankTransfer */
final class BankTransferResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account' => $this->account,
            'amount_cny_fen' => $this->amount_cny_fen,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
