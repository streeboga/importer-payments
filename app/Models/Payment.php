<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $deal_id
 * @property int $importer_id
 * @property int $amount_rub_kopeks
 * @property int $amount_cny_fen
 * @property string $idempotency_key
 * @property PaymentStatus $status
 * @property string|null $bank_transfer_id
 * @property string|null $error_code
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $refunded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Deal $deal
 * @property-read Importer $importer
 */
final class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'deal_id',
        'importer_id',
        'amount_rub_kopeks',
        'amount_cny_fen',
        'idempotency_key',
        'status',
        'bank_transfer_id',
        'error_code',
        'confirmed_at',
        'refunded_at',
    ];

    #[\Override]
    protected function casts(): array
    {
        return [
            'amount_rub_kopeks' => 'integer',
            'amount_cny_fen' => 'integer',
            'status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /** @return BelongsTo<Importer, $this> */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(Importer::class);
    }
}
