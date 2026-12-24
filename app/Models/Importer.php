<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ImporterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Importer extends Model
{
    /** @use HasFactory<ImporterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'balance_rub_kopeks'];

    protected function casts(): array
    {
        return ['balance_rub_kopeks' => 'integer'];
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
