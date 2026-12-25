<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ImporterFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property int $balance_rub_kopeks
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Deal> $deals
 */
final class Importer extends Model
{
    /** @use HasFactory<ImporterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'balance_rub_kopeks'];

    #[\Override]
    protected function casts(): array
    {
        return ['balance_rub_kopeks' => 'integer'];
    }

    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
