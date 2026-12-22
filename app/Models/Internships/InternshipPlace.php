<?php

namespace App\Models\Internships;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipPlace extends Model
{
    protected $table = 'pkl_places';

    protected $fillable = [
        'name',
        'address',
        'contact',
        'email',
        'latitude',
        'longitude',
        'attendance_radius_meters',
        'work_days',
        'check_in_start',
        'check_in_end',
        'check_out_start',
        'check_out_end',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'latitude' => 'decimal:2',
            'longitude' => 'decimal:2',
            'attendance_radius_meters' => 'integer',
            'work_days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function pklPlaceHolidays(): HasMany
    {
        return $this->hasMany(InternshipPlaceHoliday::class, 'pkl_place_id');
    }

    public function pklMentors(): HasMany
    {
        return $this->hasMany(InternshipMentor::class, 'pkl_place_id');
    }

    public function pklPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'pkl_place_id');
    }
}
