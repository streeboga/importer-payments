<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ExporterFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $bank_account
 * @property int $balance_cny_fen
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Deal> $deals
 */
final class Exporter extends Model
{
    /** @use HasFactory<ExporterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'bank_account', 'balance_cny_fen'];

    #[\Override]
    protected function casts(): array
    {
        return ['balance_cny_fen' => 'integer'];
    }

    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
