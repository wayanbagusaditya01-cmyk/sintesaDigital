<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicDutyRoster;
use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicStudentAttendanceRecord;
use App\Models\Academics\AcademicTeacherAttendanceRecord;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Exams\ExamSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $table = 'semesters';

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

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'semester_id');
    }

    public function academicTeacherAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicTeacherAttendanceRecord::class, 'semester_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'semester_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'semester_id');
    }

    public function academicDutyRosters(): HasMany
    {
        return $this->hasMany(AcademicDutyRoster::class, 'semester_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'semester_id');
    }
}
