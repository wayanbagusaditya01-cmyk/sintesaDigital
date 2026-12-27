<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicStudentAttendanceRecord;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Exams\ExamSchedule;
use App\Models\Exams\Question;
use App\Models\Exams\QuestionPackage;
use App\Models\StudentAffairs\StudentAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $table = 'subjects';

    protected $fillable = [
        'department_id',
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'department_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'subject_id');
    }

    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'subject_id');
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'subject_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'subject_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'subject_id');
    }

    public function questionPackages(): HasMany
    {
        return $this->hasMany(QuestionPackage::class, 'subject_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'subject_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'subject_id');
    }
}
