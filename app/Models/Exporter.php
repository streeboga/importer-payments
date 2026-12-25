<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ExporterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exporter extends Model
{
    /** @use HasFactory<ExporterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'bank_account'];

    protected function casts(): array
    {
        return ['balance_cny_fen' => 'integer'];
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
