<?php

namespace App\Models\Academics;

use App\Models\Core\AcademicYear;
use App\Models\Core\Semester;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicDutyRoster extends Model
{
    protected $table = 'academic_duty_rosters';

    protected $fillable = [
        'teacher_profile_id',
        'academic_year_id',
        'semester_id',
        'day_of_week',
        'time_label',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'teacher_profile_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'day_of_week' => 'integer',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }
}
