<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $kost_id
 * @property string $disk
 * @property string $path
 * @property int $attempts
 * @property Carbon|null $next_attempt_at
 * @property string|null $last_error
 * @property Carbon|null $cleaned_at
 */
#[Fillable([
    'kost_id',
    'disk',
    'path',
    'attempts',
    'next_attempt_at',
    'last_error',
    'cleaned_at',
])]
class KostFileCleanup extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'cleaned_at' => 'datetime',
        ];
    }
}
