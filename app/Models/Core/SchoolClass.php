<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Exams\ExamClass;
use App\Models\StudentAffairs\DutyReport;
use App\Models\StudentAffairs\StudentAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'academic_year_id',
        'grade_level_id',
        'department_id',
        'name',
        'capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'academic_year_id' => 'integer',
            'grade_level_id' => 'integer',
            'department_id' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function studentEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'class_id');
    }

    public function homeroomAssignments(): HasMany
    {
        return $this->hasMany(HomeroomAssignment::class, 'class_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'class_id');
    }

    public function dutyReports(): HasMany
    {
        return $this->hasMany(DutyReport::class, 'class_id');
    }

    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'class_id');
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'class_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'class_id');
    }

    public function examClasses(): HasMany
    {
        return $this->hasMany(ExamClass::class, 'class_id');
    }
}
