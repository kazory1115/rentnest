<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingFileDeletion extends Model
{
    protected $fillable = [
        'disk',
        'path',
        'path_hash',
        'attempts',
        'last_error',
        'last_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'last_attempt_at' => 'datetime',
        ];
    }
}
