<?php

namespace App\Models\Core;

use App\Models\Academics\AcademicDutyRoster;
use App\Models\Academics\AcademicSchedule;
use App\Models\Academics\AcademicStudentAttendanceRecord;
use App\Models\Academics\AcademicTeacherAttendanceRecord;
use App\Models\Academics\AcademicTeachingJournal;
use App\Models\Exams\ExamSchedule;
use App\Models\Internships\InternshipPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $table = 'academic_years';

    protected $fillable = [
        'name',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class, 'academic_year_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'academic_year_id');
    }

    public function pklPeriods(): HasMany
    {
        return $this->hasMany(InternshipPeriod::class, 'academic_year_id');
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'academic_year_id');
    }

    public function academicTeacherAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicTeacherAttendanceRecord::class, 'academic_year_id');
    }

    public function academicStudentAttendanceRecords(): HasMany
    {
        return $this->hasMany(AcademicStudentAttendanceRecord::class, 'academic_year_id');
    }

    public function academicTeachingJournals(): HasMany
    {
        return $this->hasMany(AcademicTeachingJournal::class, 'academic_year_id');
    }

    public function academicDutyRosters(): HasMany
    {
        return $this->hasMany(AcademicDutyRoster::class, 'academic_year_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'academic_year_id');
    }
}
