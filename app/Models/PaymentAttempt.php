<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    protected $fillable = ['payment_id', 'result', 'error_code'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
