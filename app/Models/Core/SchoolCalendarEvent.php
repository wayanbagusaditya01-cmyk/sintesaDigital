<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class SchoolCalendarEvent extends Model
{
    protected $table = 'school_calendar_events';

    protected $fillable = [
        'title',
        'description',
        'event_type',
        'starts_at',
        'ends_at',
        'is_all_day',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
        ];
    }
}
