<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DealStatus;
use Database\Factories\DealFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $importer_id
 * @property int $exporter_id
 * @property int $amount_cny_fen
 * @property int $amount_rub_kopeks
 * @property DealStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Importer $importer
 * @property-read Exporter $exporter
 * @property-read Payment|null $payment
 */
final class Deal extends Model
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

    #[\Override]
    protected function casts(): array
    {
        return [
            'amount_cny_fen' => 'integer',
            'amount_rub_kopeks' => 'integer',
            'status' => DealStatus::class,
        ];
    }

    /** @return BelongsTo<Importer, $this> */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(Importer::class);
    }

    /** @return BelongsTo<Exporter, $this> */
    public function exporter(): BelongsTo
    {
        return $this->belongsTo(Exporter::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
