<?php

namespace App\Models\Internships;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipPlaceHoliday extends Model
{
    protected $table = 'pkl_place_holidays';

    protected $fillable = [
        'pkl_place_id',
        'starts_on',
        'ends_on',
        'name',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_place_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function pklPlace(): BelongsTo
    {
        return $this->belongsTo(InternshipPlace::class, 'pkl_place_id');
    }
}
