<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['cny_rub_rate_kopecks'];

    protected function casts(): array
    {
        return ['cny_rub_rate_kopecks' => 'integer'];
    }
}
