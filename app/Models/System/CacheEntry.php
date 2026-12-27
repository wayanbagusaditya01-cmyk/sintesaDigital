<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class CacheEntry extends Model
{
    protected $table = 'cache';

    protected $fillable = [
        'key',
        'value',
        'expiration',
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'expiration' => 'integer',
        ];
    }
}
