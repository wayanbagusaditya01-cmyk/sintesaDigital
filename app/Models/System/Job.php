<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    protected $table = 'jobs';

    protected $fillable = [
        'queue',
        'payload',
        'attempts',
        'reserved_at',
        'available_at',
    ];

    public $timestamps = false;

    protected $hidden = [
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'attempts' => 'integer',
            'reserved_at' => 'integer',
            'available_at' => 'integer',
        ];
    }
}
