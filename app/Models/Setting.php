<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cny_rub_rate_kopecks
 * @property bool $fake_bank_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Setting extends Model
{
    protected $fillable = ['cny_rub_rate_kopecks', 'fake_bank_enabled'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'cny_rub_rate_kopecks' => 'integer',
            'fake_bank_enabled' => 'boolean',
        ];
    }
}
