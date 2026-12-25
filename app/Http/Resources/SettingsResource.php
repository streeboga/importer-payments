<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Setting */
final class SettingsResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            'cny_rub_rate_kopecks' => $this->cny_rub_rate_kopecks,
            'fake_bank_enabled' => $this->fake_bank_enabled,
        ];
    }
}
