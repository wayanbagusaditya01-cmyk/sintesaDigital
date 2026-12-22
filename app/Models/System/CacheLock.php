<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class CacheLock extends Model
{
    protected $table = 'cache_locks';

    protected $fillable = [
        'key',
        'owner',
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
