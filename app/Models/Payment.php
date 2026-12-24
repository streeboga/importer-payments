<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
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

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(Importer::class);
    }
}
