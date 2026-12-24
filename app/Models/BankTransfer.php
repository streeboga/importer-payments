<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankTransfer extends Model
{
    /** @use HasFactory<BankTransferFactory> */
    use HasFactory;

    protected $fillable = [
        'idempotency_key',
        'account',
        'amount_cny_fen',
        'status',
    ];

    protected function casts(): array
    {
        return ['amount_cny_fen' => 'integer'];
    }
}
