<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $idempotency_key
 * @property string $account
 * @property int $amount_cny_fen
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class BankTransfer extends Model
{
    /** @use HasFactory<BankTransferFactory> */
    use HasFactory;

    protected $fillable = [
        'idempotency_key',
        'account',
        'amount_cny_fen',
        'status',
    ];

    #[\Override]
    protected function casts(): array
    {
        return ['amount_cny_fen' => 'integer'];
    }
}
