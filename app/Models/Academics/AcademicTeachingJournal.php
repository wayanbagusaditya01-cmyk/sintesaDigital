<?php

namespace App\Models\Academics;

use App\Models\Core\AcademicYear;
use App\Models\Core\SchoolClass;
use App\Models\Core\Semester;
use App\Models\Core\Subject;
use App\Models\Core\TeacherProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTeachingJournal extends Model
{
    protected $table = 'academic_teaching_journals';

    protected $fillable = [
        'academic_schedule_id',
        'teacher_profile_id',
        'class_id',
        'subject_id',
        'academic_year_id',
        'semester_id',
        'journal_date',
        'lesson_period',
        'meeting_number',
        'competency_summary',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'academic_schedule_id' => 'integer',
            'teacher_profile_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'journal_date' => 'date',
            'lesson_period' => 'integer',
            'meeting_number' => 'integer',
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_profile_id');
    }

    public function academicSchedule(): BelongsTo
    {
        return $this->belongsTo(AcademicSchedule::class, 'academic_schedule_id');
    }
}
