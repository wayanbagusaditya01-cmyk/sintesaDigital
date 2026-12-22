<?php

namespace App\Models\Internships;

use App\Models\Core\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipPeriod extends Model
{
    protected $table = 'pkl_periods';

    protected $fillable = [
        'academic_year_id',
        'name',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'academic_year_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function pklPlacements(): HasMany
    {
        return $this->hasMany(InternshipPlacement::class, 'pkl_period_id');
    }
}
