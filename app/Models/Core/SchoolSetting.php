<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $table = 'school_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'group_name',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'setting_value' => 'array',
        ];
    }
}
