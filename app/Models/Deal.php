<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DealStatus;
use Database\Factories\DealFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Deal extends Model
{
    /** @use HasFactory<DealFactory> */
    use HasFactory;

    protected $fillable = [
        'importer_id',
        'exporter_id',
        'amount_cny_fen',
        'amount_rub_kopeks',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount_cny_fen' => 'integer',
            'amount_rub_kopeks' => 'integer',
            'status' => DealStatus::class,
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(Importer::class);
    }

    public function exporter(): BelongsTo
    {
        return $this->belongsTo(Exporter::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
