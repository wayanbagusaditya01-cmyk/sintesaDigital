<?php

namespace App\Models\Internships;

use App\Models\Core\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipPlacement extends Model
{
    protected $table = 'pkl_placements';

    protected $fillable = [
        'pkl_period_id',
        'pkl_place_id',
        'student_profile_id',
        'student_enrollment_id',
        'school_mentor_id',
        'industry_mentor_id',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'pkl_period_id' => 'integer',
            'pkl_place_id' => 'integer',
            'student_profile_id' => 'integer',
            'student_enrollment_id' => 'integer',
            'school_mentor_id' => 'integer',
            'industry_mentor_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function industryMentor(): BelongsTo
    {
        return $this->belongsTo(InternshipMentor::class, 'industry_mentor_id');
    }

    public function schoolMentor(): BelongsTo
    {
        return $this->belongsTo(InternshipMentor::class, 'school_mentor_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function pklPlace(): BelongsTo
    {
        return $this->belongsTo(InternshipPlace::class, 'pkl_place_id');
    }

    public function pklPeriod(): BelongsTo
    {
        return $this->belongsTo(InternshipPeriod::class, 'pkl_period_id');
    }

    public function pklAttendanceRecords(): HasMany
    {
        return $this->hasMany(InternshipAttendanceRecord::class, 'pkl_placement_id');
    }

    public function pklJournalEntries(): HasMany
    {
        return $this->hasMany(InternshipJournalEntry::class, 'pkl_placement_id');
    }

    public function pklGrades(): HasMany
    {
        return $this->hasMany(InternshipGrade::class, 'pkl_placement_id');
    }
}
