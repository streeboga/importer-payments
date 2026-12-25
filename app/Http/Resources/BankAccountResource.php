<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Exporter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Exporter */
final class BankAccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'account' => $this->bank_account,
            'balance_cny_fen' => $this->balance_cny_fen,
        ];
    }
}
