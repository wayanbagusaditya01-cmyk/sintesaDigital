<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class FailedJob extends Model
{
    protected $table = 'failed_jobs';

    protected $fillable = [
        'uuid',
        'connection',
        'queue',
        'payload',
        'exception',
        'failed_at',
    ];

    public $timestamps = false;

    protected $hidden = [
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'failed_at' => 'datetime',
        ];
    }
}
